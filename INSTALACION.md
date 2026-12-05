# Cómo arrancar en tu computadora (Windows + Laravel Herd)

1. Instalar **Laravel Herd para Windows**: https://herd.laravel.com (incluye PHP, Composer y Node).
2. Instalar **Git** si no lo tienes.
3. Abrir PowerShell y clonar el proyecto dentro de la carpeta de Herd:

```powershell
cd ~\Herd
git clone https://github.com/M1chaelxx/Pagina-de-estudio.git
cd Pagina-de-estudio
git checkout claude/amazing-allen-5mbwya
```

4. Ver la maqueta (diseño): abrir `maqueta\index.html` con doble clic.
5. Cuando exista el proyecto Laravel (Etapa 1), se encenderá así:

```powershell
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
```

Herd publica la carpeta solo: `http://pagina-de-estudio.test`.

Para recibir mis cambios nuevos: `git pull` dentro de la carpeta.
