#!/usr/bin/env bash
# Instalação nova e isolada, sem alterar o banco ou a configuração do Fecho 1.
set -euo pipefail
cd -- "$(dirname -- "$0")"
destino=/var/www/fecho-2
conf=/etc/nginx/sites-available/fecho2.conf
link=/etc/nginx/sites-enabled/fecho2.conf
ip_local="${1:-127.0.0.1}"
falha() { echo "Fecho • $*" >&2; exit 1; }
[[ $EUID -ne 0 ]] || falha 'Execute bash instalar.sh como usuário comum.'
for cmd in php8.3 composer sudo ss curl ip systemctl; do
    command -v "$cmd" >/dev/null || falha "Falta o comando $cmd. Consulte o README.md."
done
[[ -f composer.lock && -f deploy/fecho2.conf ]] || falha 'Extraia o ZIP completo.'
[[ $ip_local =~ ^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$ ]] || falha 'Informe um endereço IPv4.'
ip -o -4 addr show | awk '{split($4,a,"/");print a[1]}' | grep -Fxq "$ip_local" || falha 'Esse IP não está atribuído ao computador.'
[[ -S /run/php/php8.3-fpm.sock ]] || falha 'Verifique o PHP-FPM 8.3.'
systemctl is-active --quiet nginx || falha 'O Nginx precisa estar ativo.'
[[ -z "$(ss -H -ltn 'sport = :9019')" ]] || falha 'A porta 9019 já está em uso.'
for alvo in "$destino" "$conf" "$link"; do
    [[ ! -e "$alvo" && ! -L "$alvo" ]] || falha "$alvo já existe. Nenhum arquivo foi substituído."
done
php8.3 -r 'foreach (["pdo_sqlite","mbstring","dom","xml","xmlwriter","curl","fileinfo"] as $ext) if (!extension_loaded($ext)) {fwrite(STDERR,"Falta a extensão $ext. Consulte README.md.\n"); exit(1);}'
sudo nginx -t
tmp=$(mktemp -d)
trap 'rm -rf -- "$tmp"' EXIT
cp deploy/fecho2.conf "$tmp/fecho2.conf"
if [[ $ip_local != 127.0.0.1 ]]; then
    sed -i "s/server_name localhost/ listen $ip_local:9019;\n    server_name $ip_local localhost/" "$tmp/fecho2.conf"
fi
pasta="$tmp/app"
mkdir -p "$pasta"/{database,bootstrap/cache,storage/app/private,storage/framework/{cache/data,views,sessions},storage/logs}
cp -R .env.example composer.json composer.lock artisan app config public resources routes "$pasta/"
cp -R database/migrations "$pasta/database/"
cp bootstrap/*.php "$pasta/bootstrap/"
sed -i "s|^APP_URL=.*|APP_URL=http://$ip_local:9019|" "$pasta/.env.example"
(
    cd "$pasta"
    php8.3 "$(command -v composer)" install --prefer-dist --no-interaction --no-progress --no-dev
    php8.3 "$(command -v composer)" check-platform-reqs --no-dev
    php8.3 "$(command -v composer)" setup
    php8.3 artisan fecho:exemplos > "$tmp/acessos"
)
sudo mkdir -p /var/www
sudo mkdir -m 750 "$destino"
sudo cp -R "$pasta/." "$destino/"
sudo chown -R "$(id -un):www-data" "$destino"
sudo chmod -R u+rwX,g+rX,o-rwx "$destino"
sudo chmod -R g+rwX "$destino/storage" "$destino/bootstrap/cache" "$destino/database"
sudo find "$destino/storage" "$destino/bootstrap/cache" "$destino/database" -type d -exec chmod g+s {} +
sudo install -m 0644 "$tmp/fecho2.conf" "$conf"
sudo ln -s "$conf" "$link"
if ! sudo nginx -t || ! sudo systemctl reload nginx; then
    sudo unlink "$link"
    falha 'Falha na ativação. O link novo foi retirado de sites-enabled.'
fi
cat "$tmp/acessos"
curl --noproxy '*' --retry 4 --retry-connrefused -fsS "http://$ip_local:9019/entrar" -o /dev/null || falha 'Confira /var/log/nginx/error.log e o serviço php8.3-fpm.'
echo "Fecho 2 pronto! Abra http://$ip_local:9019"
