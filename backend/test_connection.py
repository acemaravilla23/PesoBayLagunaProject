import os
import json
from urllib.request import urlopen, Request
from urllib.error import URLError, HTTPError
from dotenv import load_dotenv


def main():
    load_dotenv()

    host = os.getenv("SERVER_HOST") or os.getenv("NETWORK_HOST", "127.0.0.1")
    port = int(os.getenv("SERVER_PORT", "5000"))
    url = f"http://{host}:{port}/health/"

    print(f"Checking Flask health at: {url}")
    try:
        req = Request(url, method="GET")
        with urlopen(req, timeout=5) as resp:
            body = resp.read()
            print(f"Status: {resp.status}")
            try:
                data = json.loads(body)
                print(f"Body: {data}")
            except Exception:
                print(f"Body: {body.decode('utf-8', 'ignore')}")

            if resp.status == 200:
                print("Flask connection OK.")
            else:
                print("Flask responded but not OK status.")
    except HTTPError as e:
        print(f"HTTPError: {e.code} - {e.reason}")
        try:
            print(e.read().decode())
        except Exception:
            pass
    except URLError as e:
        print(f"URLError: {e.reason}")
    except Exception as e:
        print(f"Error: {e}")


if __name__ == "__main__":
    main()
