FROM dunglas/frankenphp:php8.3
RUN install-php-extensions intl
WORKDIR /app
COPY . .
# Data lives in /data (mount a volume there): JSON database, sessions, uploaded photos.
RUN mkdir -p /seed \
 && cp writable/database_v3.json /seed/ \
 && rm -rf writable public/img/produk \
 && ln -s /data writable \
 && ln -s /data/produk public/img/produk
CMD ["sh", "/app/start.sh"]
