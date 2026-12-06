@echo off
echo Setting up HTTPS for development...

REM Check if OpenSSL is available
where openssl >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo OpenSSL not found. Please install OpenSSL or use HTTP mode.
    echo You can download OpenSSL from: https://slproweb.com/products/Win32OpenSSL.html
    pause
    exit /b 1
)

REM Create ssl directory
if not exist "ssl" mkdir ssl

echo Generating SSL certificate for IP: 10.126.147.176

REM Create config file for certificate
echo [req] > ssl\cert.conf
echo distinguished_name = req_distinguished_name >> ssl\cert.conf
echo x509_extensions = v3_req >> ssl\cert.conf
echo prompt = no >> ssl\cert.conf
echo [req_distinguished_name] >> ssl\cert.conf
echo C = US >> ssl\cert.conf
echo ST = State >> ssl\cert.conf
echo L = City >> ssl\cert.conf
echo O = Development >> ssl\cert.conf
echo CN = 10.126.147.176 >> ssl\cert.conf
echo [v3_req] >> ssl\cert.conf
echo keyUsage = keyEncipherment, dataEncipherment >> ssl\cert.conf
echo extendedKeyUsage = serverAuth >> ssl\cert.conf
echo subjectAltName = @alt_names >> ssl\cert.conf
echo [alt_names] >> ssl\cert.conf
echo IP.1 = 10.126.147.176 >> ssl\cert.conf
echo IP.2 = 127.0.0.1 >> ssl\cert.conf
echo DNS.1 = localhost >> ssl\cert.conf

REM Generate private key and certificate
openssl req -x509 -nodes -days 365 -newkey rsa:2048 -keyout ssl\localhost.key -out ssl\localhost.crt -config ssl\cert.conf

if exist "ssl\localhost.key" (
    echo SSL certificates generated successfully!
    echo.
    echo To enable HTTPS:
    echo 1. Edit vite.config.js and set USE_HTTPS = true
    echo 2. Run: composer run dev
    echo 3. Access: https://10.126.147.176:8000
    echo.
    echo Note: Your browser will show a security warning for self-signed certificates.
    echo Click "Advanced" and "Proceed to 10.126.147.176" to continue.
) else (
    echo Failed to generate SSL certificates.
)

pause
