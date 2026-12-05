# Cómo arrancar en tu computadora (Windows + Laravel Herd)

## Una sola vez
1. Instalar **Laravel Herd para Windows** (https://herd.laravel.com), abrirlo y completar la configuración inicial.
2. Instalar **GitHub Desktop** y clonar este repositorio en `C:\Users\TU-USUARIO\Herd\Pagina-de-estudio`.
3. Cambiar a la rama `claude/amazing-allen-5mbwya` (Current Branch).
4. En GitHub Desktop: **Repository → Open in Command Prompt** (abre la terminal dentro del proyecto) y ejecutar, uno por uno:

```
composer install
copy .env.example .env
php artisan key:generate
type nul > database\database.sqlite
php artisan migrate
npm install
npm run build
```

5. Abrir en el navegador: **http://pagina-de-estudio.test**

## Cada vez que haya cambios nuevos
En GitHub Desktop: **Fetch origin** y **Pull origin**. Después, en la terminal del proyecto:

```
composer install
php artisan migrate
npm install
npm run build
```

## Para ver el diseño (maqueta)
Abrir `maqueta\index.html` con doble clic.

## Para correr las pruebas automáticas
```
php artisan test
```
