INVENTARIO WEB PWA - PHP + MYSQL - ORIENTADO A INFINITYFREE

1) DÓNDE SUBIR LOS ARCHIVOS EN INFINITYFREE
   - Sube TODO el contenido de esta carpeta dentro de:
     htdocs/
   - Si usas dominio agregado, puede ser:
     tu-dominio.com/htdocs/

2) CREAR LA BASE DE DATOS
   - En el panel de InfinityFree entra a MySQL Databases.
   - Crea una base de datos.
   - Copia estos datos:
     DB_HOST, DB_NAME, DB_USER, DB_PASS.

3) CONFIGURAR LA CONEXIÓN
   - Abre el archivo:
     config/db.php
   - Cambia estos valores:
     $DB_HOST = 'sqlXXX.infinityfree.com';
     $DB_NAME = 'if0_xxxxx_inventario';
     $DB_USER = 'if0_xxxxx';
     $DB_PASS = 'TU_PASSWORD';

4) IMPORTAR TABLAS
   - Entra a phpMyAdmin desde InfinityFree.
   - Selecciona tu base de datos.
   - Importa el archivo:
     database.sql

5) USUARIO INICIAL
   Usuario: admin
   Contraseña: Admin123

6) ARCHIVOS IMPORTANTES
   - index.php: pantalla de carga.
   - login.php: inicio de sesión.
   - dashboard.php: panel principal.
   - productos.php: alta, edición y baja de productos.
   - categorias.php: alta, edición y baja de categorías.
   - movimientos.php: entradas y salidas de inventario.
   - reportes.php: reportes básicos.
   - usuarios.php: administración de usuarios.
   - manifest.json y service-worker.js: archivos PWA.

7) NOTA PWA
   Para que se pueda instalar como app móvil, lo ideal es usar HTTPS.
   InfinityFree permite usar SSL en sus opciones de hosting.

8) SI LO SUBES EN UNA SUBCARPETA
   Si no lo subes directo en htdocs, abre config/app.php y cambia:
   define('APP_BASE', '');
   Por ejemplo:
   define('APP_BASE', '/inventario');
