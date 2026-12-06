#!/usr/bin/env bash
# Laravel Forge deploy script — sunucuda bu script proje kökünde çalıştırılır.
# Forge "Deploy Script" alanına şunu yazabilirsiniz: bash forge-deploy.sh
#
# GÜVENLİK: Bu script veri silmez. migrate:fresh / db:wipe çalıştırmaz.
# Sadece yeni migration'ları uygular ve eksik admin kullanıcısını oluşturur.

set -e

echo "Deploy başladı: $(date -Iseconds)"

# Aynı anda iki deploy (Forge + manuel) npm'i bozar → ENOTEMPTY
DEPLOY_LOCK="${FORGE_SITE_PATH:-$(pwd)}/.forge-deploy.lock"
exec 200>"$DEPLOY_LOCK"
if ! flock -n 200; then
  echo "Başka bir deploy çalışıyor, sıra bekleniyor..."
  flock 200
fi

BRANCH="${FORGE_SITE_BRANCH:-main}"
FORGE_COMPOSER="${FORGE_COMPOSER:-composer}"

# Forge site PHP'si sunucuda yoksa (ör. php8.4) kurulu 8.3+ sürümü kullan.
# composer.json php ^8.3 ister; 8.2 ile kurulum durur.
pick_php() {
  local candidate
  if [ -n "${1:-}" ] && command -v "$1" >/dev/null 2>&1; then
    printf '%s\n' "$1"
    return 0
  fi
  for candidate in php8.5 php8.3 php8.4 php; do
    if command -v "$candidate" >/dev/null 2>&1; then
      printf '%s\n' "$candidate"
      return 0
    fi
  done
  return 1
}

REQUESTED_PHP="${FORGE_PHP:-php}"
if ! FORGE_PHP="$(pick_php "$REQUESTED_PHP")"; then
  echo "HATA: Sunucuda PHP 8.3 veya 8.5 yok. İstenen komut: ${REQUESTED_PHP}."
  echo "Forge → Server → PHP ile 8.3 veya 8.5 kurun, Site → PHP sürümünü ona alın."
  exit 1
fi
if [ "$FORGE_PHP" != "$REQUESTED_PHP" ]; then
  echo "UYARI: ${REQUESTED_PHP} yok. Yerine ${FORGE_PHP} kullanılıyor."
fi
if ! "$FORGE_PHP" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);'; then
  echo "HATA: $($FORGE_PHP -r 'echo PHP_VERSION;') çok eski. Site PHP sürümü 8.3 veya 8.5 olmalı."
  exit 1
fi

# composer bazen "php8.4 /usr/bin/composer" olarak gelir; o php yoksa seçilen php ile çalıştır.
COMPOSER_BIN="$(command -v composer || true)"
case "$FORGE_COMPOSER" in
  php8.*|php\ *)
    if [ -n "$COMPOSER_BIN" ]; then
      FORGE_COMPOSER="$FORGE_PHP $COMPOSER_BIN"
    fi
    ;;
esac

# 1. Son kodu çek — sunucuda kalan npm/package-lock değişikliklerini repoya hizala (.env dokunulmaz)
git fetch origin "$BRANCH"
git reset --hard "origin/$BRANCH"

# 2. PHP bağımlılıkları (production)
$FORGE_COMPOSER install --no-interaction --prefer-dist --optimize-autoloader --no-dev

# 3. Veritabanı — sadece bekleyen migration'lar (idempotent, veri silmez)
$FORGE_PHP artisan migrate --force

# 3b. Admin kullanıcı yoksa oluştur; mevcut şifreye dokunma
$FORGE_PHP artisan db:seed --class=Database\\Seeders\\SuperAdminSeeder --force

# 3c. İl/ilçe — tablo boşsa bir kez doldur (mevcut kayıtları ezmez)
$FORGE_PHP artisan turkey-locations:sync --if-empty || echo "Turkiye konum senkronu atlandı."

# 3d. Kasa defteri — tahsilat/gider/ödeme başına tek hareket (veri silmez, alış faturasına dokunmaz)
$FORGE_PHP artisan kasa:sync-ledger || echo "Kasa defter senkronu atlandı."

# 4. Frontend — repoda public/build varsa sunucuda npm çalıştırmayız (Forge npm hatalarını önler)
# CSS değiştirdiyseniz: yerelde npm run build + public/build ve .frontend-build-hash commit edin.
# Sunucuda zorunlu npm: FORCE_NPM_BUILD=1 bash forge-deploy.sh
sha256_files() {
  if command -v sha256sum >/dev/null 2>&1; then
    sha256sum "$@" | sha256sum | awk '{print $1}'
  elif command -v shasum >/dev/null 2>&1; then
    shasum -a 256 "$@" | shasum -a 256 | awk '{print $1}'
  else
    echo ""
  fi
}

frontend_deps_hash() {
  if [ -f package-lock.json ]; then
    sha256_files package.json package-lock.json
  elif [ -f package.json ]; then
    if command -v sha256sum >/dev/null 2>&1; then
      sha256sum package.json | awk '{print $1}'
    elif command -v shasum >/dev/null 2>&1; then
      shasum -a 256 package.json | awk '{print $1}'
    else
      echo ""
    fi
  else
    echo ""
  fi
}

need_npm_build=0
if [ ! -f public/build/manifest.json ]; then
  need_npm_build=1
elif [ "${FORCE_NPM_BUILD:-0}" = "1" ]; then
  need_npm_build=1
else
  CURRENT_HASH="$(frontend_deps_hash)"
  SAVED_HASH=""
  [ -f .frontend-build-hash ] && SAVED_HASH="$(tr -d '[:space:]' < .frontend-build-hash)"
  if [ -n "$CURRENT_HASH" ] && [ "$CURRENT_HASH" != "$SAVED_HASH" ]; then
    need_npm_build=1
  fi
fi

if [ "$need_npm_build" -eq 0 ]; then
  echo "public/build repoda güncel; sunucuda npm atlandı."
elif [ -f package.json ]; then
  export NPM_CONFIG_PRODUCTION=false
  export CI=true
  rm -rf node_modules node_modules.stale.* 2>/dev/null || true

  npm_install_frontend() {
    if [ -f package-lock.json ]; then
      npm ci --no-audit --no-fund
    else
      npm install --no-audit --no-fund
    fi
  }

  if ! npm_install_frontend; then
    echo "npm kurulumu başarısız; node_modules silinip yeniden denenecek..."
    rm -rf node_modules
    sleep 2
    npm_install_frontend
  fi

  if [ ! -x node_modules/.bin/vite ]; then
    echo "HATA: vite bulunamadı (node_modules/.bin/vite)."
    exit 1
  fi
  node_modules/.bin/vite build
  frontend_deps_hash > .frontend-build-hash
else
  echo "package.json yok; npm atlandı."
fi

if [ ! -f public/build/manifest.json ]; then
  echo "HATA: public/build/manifest.json yok. Yerelde npm run build yapıp public/build commit edin."
  exit 1
fi

# 5. storage / bootstrap/cache — eski Forge script'inizde olmadığı gibi laravel.log'a dokunmayız
mkdir -p storage/logs storage/framework/{sessions,views,cache,data} storage/app/public bootstrap/cache || true
STORAGE_OWNER="${FORGE_SITE_USER:-forge}"
if id "$STORAGE_OWNER" >/dev/null 2>&1; then
  STORAGE_CHOWN="$STORAGE_OWNER:$STORAGE_OWNER"
else
  STORAGE_CHOWN="$(whoami):$(whoami)"
fi
sudo chown -R "$STORAGE_CHOWN" storage bootstrap/cache 2>/dev/null || true
sudo chmod -R ug+rwx storage bootstrap/cache 2>/dev/null || chmod -R ug+rwx storage bootstrap/cache 2>/dev/null || true

# 6. Cache (config/route/view — veritabanına dokunmaz)
$FORGE_PHP artisan optimize:clear
$FORGE_PHP artisan config:cache
$FORGE_PHP artisan route:clear
$FORGE_PHP artisan route:cache
$FORGE_PHP artisan route:list --name=sales.delivered --quiet || { echo "HATA: sales.delivered route kaydı yok."; exit 1; }
$FORGE_PHP artisan route:list --name=catalog.index --quiet || { echo "HATA: catalog.index (/katalog) route kaydı yok. route:clear && deploy tekrar."; exit 1; }
$FORGE_PHP artisan view:cache
# Blade bazen geçerli görünüp bozuk PHP üretir. Eşzamanlı view:clear
# yarışında dosya kaybolursa deploy'u düşürme; yeniden cache'le.
lint_failed=0
shopt -s nullglob
for compiled in storage/framework/views/*.php; do
  [ -f "$compiled" ] || continue
  if ! $FORGE_PHP -l "$compiled" >/dev/null 2>&1; then
    echo "UYARI: derlenmiş view lint başarısız: $compiled"
    lint_failed=1
    break
  fi
done
shopt -u nullglob
if [ "$lint_failed" -eq 1 ]; then
  echo "View cache yenileniyor..."
  $FORGE_PHP artisan view:clear || true
  $FORGE_PHP artisan view:cache
fi

# OPcache eski route/config dosyalarını tutmasın (eşzamanlı reload kilidi)
if [ -n "${FORGE_PHP_FPM:-}" ]; then
  touch /tmp/fpmlock 2>/dev/null || true
  (
    flock -w 10 9 || exit 1
    echo 'Reloading PHP FPM...'
    sudo -S service "$FORGE_PHP_FPM" reload
  ) 9</tmp/fpmlock || true
fi

# 7. Storage link (dosya silmez, sembolik link oluşturur)
if [ ! -L public/storage ]; then
  $FORGE_PHP artisan storage:link
else
  echo "Storage link zaten mevcut."
fi

# 8. Queue worker yenile
$FORGE_PHP artisan queue:restart || true

echo "Deploy tamamlandı: $(date -Iseconds)"
echo ""
echo "Not: Profil fotoğrafı 413 hatası alırsanız Forge Nginx yapılandırmasına şunu ekleyin:"
echo "  client_max_body_size 20M;"
echo "  (deploy/nginx-upload-limits.conf dosyasına bakın)"
