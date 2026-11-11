# Dockerfile explícito para despliegue en Railway (u otro host con Docker).
# Evita depender de la detección automática de Railpack/Nixpacks, que en
# este proyecto confundía la carpeta public/ con un sitio estático y no
# instalaba la extensión pdo_mysql por defecto.

FROM php:8.2-cli

# Extensiones de PHP que el proyecto necesita (PDO + driver de MySQL).
RUN docker-php-ext-install pdo pdo_mysql mysqli

WORKDIR /app
COPY . /app

# Railway asigna el puerto real en la variable de entorno PORT.
# El servidor embebido de PHP sirve todo desde public/ (nuestro front controller).
EXPOSE 8080
CMD php -S 0.0.0.0:${PORT:-8080} -t public
