## Requisitos IA

1. DEFINIR LA RUTA DONDE SE HA PEGADO LA CARPETA:
    APP_DIR=/opt/llm-sql
    cd "$APP_DIR"


2. Instalar Python y soporte para venv:

    sudo apt update
    sudo apt install -y python3 python3-venv python3-pip python3-full

    * python3-venv es imprescindible para evitar el problema de externally-managed-environment.

3. Instalar PHP como runtime y extensiones necesarias.
    
    sudo apt install -y php php-cli php-common php-mbstring php-xml php-curl php-redis php-mysql

    * php-mysql habilita pdo_mysql para MariaDB/MySQL.

4. Composer:
    4. 1. Instalar composer si no esta instalado:

        composer --version || sudo apt install -y composer

    4. 2. Instalar dependencias PHP (vendor/autoload.php):

        cd "$APP_DIR"
        composer install --no-dev --optimize-autoloader --no-interaction

    4. 3. Comprobaciones:

        test -f "$APP_DIR/vendor/autoload.php" && echo "OK: autoload.php encontrado"
        php -r "require '$APP_DIR/vendor/autoload.php'; echo 'OK\n';"

 

5. Instalar Redis, cola + historial:

    sudo apt install -y redis-server
    sudo systemctl enable --now redis-server
    redis-cli ping

    * Debe devolver PONG.


6. Instalar Ollama y descargar modelos:
    6. 1. Instalar Ollama

        curl -fsSL https://ollama.com/install.sh | sh

    6. 2. Arrancar Ollama, dejarlo ejecutando en un terminal o como servicio:

        ollama serve

        * En producción se recomienda como servicio systemd, ver apartado “Modo producción”.

    6. 3. Descargar qwen2.5:7b, LLM principal:

        ollama pull qwen2.5:7b

    6. 4. Descargar phi-3:mini LLm, basico para ayuda:

        ollama pull phi-3:mini

7. Crear Venv e instalar requeriments.txt (servicio Python):

    cd "$APP_DIR"
    python3 -m venv ia_service/.venv
    source ia_service/.venv/bin/activate
    pip install -r ia_service/requirements.txt

8. Inicializar RAG (solo si se usa HELP con documentación)
    8. 1. Colocar documentos en "$APP_DIR/app/storage/Docs"
    8. 2. Inicializar RAG:

        cd "$APP_DIR"
        source ia_service/.venv/bin/activate
        python -m ia_service.rag_admin_cli purge
        python -m ia_service.rag_admin_cli refresh

    * En venv, se purga para eliminar datos residuales del desarrollo y se refresca con los documentos nuevos, puede llevar un tiempo.

MODO DESARROLLO (terminales)
9. Arrancar servicios para desarrollo:
    9. 1. Terminal 1 – Worker IA (Python)

        cd "$APP_DIR"
        source ia_service/.venv/bin/activate
        python -m ia_service.worker

    * Esta terminal debe quedarse ejecutando en modo escucha:
    "Worker IA escuchando en cola: ai_requests".

    9. 2. Terminal 2 – Redis (debug)
        9. 2. 1. Comprobar estado

            sudo systemctl status redis-server

        9. 2. 2. Arrancar Redis (si no está activo):

            sudo service redis-server start

        9. 2. 3. Debug manual:
            
            redis-cli
            LPUSH ai_requests '{"question": "Hola"}'
            BRPOP ai_responses 0

    9. 3. Terminal 3 – Servidor PHP
        9. 3. 1. Lanzar el servidor:

            cd "$APP_DIR/app"
            php -S 0.0.0.0:8000 -t public

            * Acceder en navegador:
            http://localhost:8000/index.php?message=TU_MENSAJE

    9. 4. Terminal opcional – Pruebas de directas de IA (Python), actua sobre el llm, sin usar el sistema llm-sql
        9. 4. 1. Para probar LLM sin Redis:
        
            cd "$APP_DIR"
            source ia_service/.venv/bin/activate

            python3 - << 'EOF'
            from ia_service.llm_router import call_llm
            print(call_llm("Explica qué es una base de datos relacional en una frase"))
            EOF


MODO PRODUCCION (servicios systemd + Apache)

10. Permisos de escritura (Apache):
    * Asegurar que app/storage/ es escribible por el usuario del servidor web (Debian/Ubuntu: www-data):

    sudo chown -R www-data:www-data "$APP_DIR/app/storage"
    sudo chmod -R 775 "$APP_DIR/app/storage"

11. ollama como servicio systemd (si no existe ya)

    11. 1. Comprobar si existe:
    
        systemctl status ollama

    11. 2. Si NO existe, crearlo:

        sudo nano /etc/systemd/system/ollama.service

    11. 3. Contenido (pegar en el archivo creado):

        [Unit]
        Description=Ollama LLM Service
        After=network-online.target
        Wants=network-online.target

        [Service]
        Type=simple
        ExecStart=/usr/bin/ollama serve
        Restart=always
        RestartSec=2

        [Install]
        WantedBy=multi-user.target

    11. 4. Activar:

        sudo systemctl daemon-reload
        sudo systemctl enable --now ollama.service
        sudo systemctl status ollama.service


12. Servicio systemd para el Worker IA (Python)
    12. 1. Crear el servicio:

        sudo nano /etc/systemd/system/llm-sql-worker.service

    12. 2. Contenido (pegar en el archivo creado modificando las rutas en caso de otra ubicacion):

        [Unit]
        Description=LLM-SQL IA Worker (Redis -> LLM -> Redis)
        After=network-online.target redis-server.service ollama.service
        Wants=network-online.target redis-server.service ollama.service

        [Service]
        Type=simple
        WorkingDirectory=/opt/llm-sql
        Environment=PYTHONUNBUFFERED=1
        ExecStart=/opt/llm-sql/ia_service/.venv/bin/python -m ia_service.worker
        Restart=always
        RestartSec=2

        [Install]
        WantedBy=multi-user.target

    12. 3. Activar y arrancar:

        sudo systemctl daemon-reload
        sudo systemctl enable --now llm-sql-worker.service
        sudo systemctl status llm-sql-worker.service

    122. 4. Ver logs:

        sudo journalctl -u llm-sql-worker.service -f

13. Apache (PHP):
    13. 1. Apache debe:
        * Servir el directorio "$APP_DIR/app/public".
        * Tener permisos de lectura/ejecucion sobre el proyecto "$APP_DIR" y escritura sobre "$APP_DIR/app/storage"

        sudo chown -R root:root "$APP_DIR"
        sudo chown -R www-data:www-data "$APP_DIR/app/storage"

        sudo chmod -R 755 "$APP_DIR"
        sudo chmod -R 775 "$APP_DIR/app/storage"

    







