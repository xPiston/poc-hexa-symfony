#!/bin/sh
set -e

cd /var/www/html

# Parametres de connexion PostgreSQL (surchargeables via l'environnement,
# valeurs par defaut alignees sur le docker-compose).
: "${PGHOST:=db}"
: "${PGPORT:=5432}"
: "${PGDATABASE:=app}"
: "${PGUSER:=app}"
: "${PGPASSWORD:=secret}"

# Dependances PHP (vendor est un volume isole -> vide au premier demarrage).
if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

# Permissions du dossier var/ (cache, logs) pour www-data, meme monte depuis l'hote macOS.
mkdir -p var
chown -R www-data:www-data var
chmod -R ug+rwX var

# Attente de PostgreSQL.
until php -r "new PDO('pgsql:host=${PGHOST};port=${PGPORT};dbname=${PGDATABASE}', '${PGUSER}', '${PGPASSWORD}');" >/dev/null 2>&1; do
    echo "En attente de PostgreSQL (${PGHOST}:${PGPORT})..."
    sleep 2
done

# Bootstrap de la base : seul le service "app" le fait (BOOTSTRAP_DB=1), pour
# eviter que "app" et "scheduler" ne rejouent schema/fixtures en concurrence.
if [ "${BOOTSTRAP_DB:-1}" = "1" ]; then
    php bin/console doctrine:schema:update --force --no-interaction
    COUNT=$(php -r "try { \$p = new PDO('pgsql:host=${PGHOST};dbname=${PGDATABASE}', '${PGUSER}', '${PGPASSWORD}'); echo \$p->query('SELECT count(*) FROM resources')->fetchColumn(); } catch (\Throwable \$e) { echo 0; }")
    if [ "$COUNT" = "0" ]; then
        php bin/console doctrine:fixtures:load --no-interaction
    fi
fi

exec "$@"
