@echo off
echo Generating SSL certificates for HTTPS development...

REM Create ssl directory if it doesn't exist
if not exist "ssl" mkdir ssl

REM Generate private key
openssl genrsa -out ssl/localhost.key 2048

REM Generate certificate signing request
openssl req -new -key ssl/localhost.key -out ssl/localhost.csr -subj "/C=US/ST=State/L=City/O=Organization/CN=10.126.147.176"

REM Generate self-signed certificate
openssl x509 -req -days 365 -in ssl/localhost.csr -signkey ssl/localhost.key -out ssl/localhost.crt

echo SSL certificates generated in ssl/ directory
echo You can now enable HTTPS in vite.config.js

pause
