import os
from app import create_app

app = create_app()

if __name__ == "__main__":
    host = os.getenv("SERVER_HOST", app.config.get("SERVER_HOST", "0.0.0.0"))
    port = int(os.getenv("SERVER_PORT", app.config.get("SERVER_PORT", 5000)))
    debug = app.config.get("DEBUG", False)
    try_hosts = [host, "0.0.0.0", "127.0.0.1", "localhost"]
    last_error = None
    for h in try_hosts:
        try:
            app.run(host=h, port=port, debug=debug)
            last_error = None
            break
        except OSError as e:
            last_error = e
            continue
    if last_error:
        raise last_error
