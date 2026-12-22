# Общие параметры проксирования в PHP-FPM (все запросы идут через public/index.php)
include fastcgi_params;
fastcgi_pass backend:9000;
fastcgi_param SCRIPT_FILENAME /var/www/html/public/index.php;
fastcgi_param SCRIPT_NAME /index.php;
fastcgi_param REQUEST_URI $request_uri;
fastcgi_param HTTP_PROXY "";
fastcgi_buffers 16 16k;
fastcgi_buffer_size 32k;
fastcgi_read_timeout 90s;
fastcgi_keep_conn on;
client_max_body_size 55m;
