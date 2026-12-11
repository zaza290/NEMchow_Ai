"""Start the local NEMChow AI service on loopback only."""

import uvicorn


HOST = "127.0.0.1"
PORT = 8002


if __name__ == "__main__":
    uvicorn.run("app:app", host=HOST, port=PORT)
