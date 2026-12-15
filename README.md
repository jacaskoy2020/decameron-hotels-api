# Hoteles Decameron — Backend API REST (`decameron-hotels-api`)

API RESTful desacoplada construida con **Laravel (PHP 8.3) + PostgreSQL 16 + DDEV**, siguiendo principios **SOLID**, Repository Pattern, Service Layer y pruebas automatizadas con **PHPUnit**.

## Ejecución local con DDEV
```bash
ddev start
ddev composer install
ddev artisan migrate --seed
# API disponible en: https://decameron-hotels-api.ddev.site/api/v1/health
```

## Calidad y Pruebas
```bash
ddev artisan test
ddev exec ./vendor/bin/pint --test
ddev exec ./vendor/bin/phpstan analyse
```
