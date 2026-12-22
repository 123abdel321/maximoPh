#!/bin/bash

echo "🚀 Iniciando despliegue..."

# Obtener últimos cambios del repositorio
echo "📥 Ejecutando git pull..."
git pull

# Limpiar configuraciones y cachés
echo "🧹 Limpiando cachés de Laravel..."
php artisan optimize:clear

# Reconstruir la caché de configuración
echo "📦 Generando config:cache..."
php artisan config:cache

# Los workers cargan el código al iniciar: se reinician para que tomen los cambios
echo "🔁 Reiniciando workers de la cola..."
php artisan horizon:terminate

echo "✅ Despliegue completado."
