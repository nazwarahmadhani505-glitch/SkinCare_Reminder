# Image PHP resmi sudah menyertakan pdo_sqlite.
FROM php:8.3-cli

WORKDIR /app
COPY . /app

# Railway memberi variabel PORT secara otomatis.
ENV PORT=8080
EXPOSE 8080

# Disarankan set SKINCARE_DB=/data/skincare.sqlite dan mount volume di /data
# agar database tidak berada di folder publik dan tetap ada setelah redeploy.
CMD ["sh", "-c", "php -S 0.0.0.0:${PORT} -t /app"]
