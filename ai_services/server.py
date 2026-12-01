import json
import os
import sys
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

import torch

CURRENT_DIR = os.path.dirname(os.path.abspath(__file__))
if CURRENT_DIR not in sys.path:
    sys.path.insert(0, CURRENT_DIR)

import predict


def warmup_model():
    model_path = os.path.join(CURRENT_DIR, "model_varietas.pth")
    classes_path = os.path.join(CURRENT_DIR, "classes_varietas.json")
    if os.path.exists(model_path) and os.path.exists(classes_path):
        predict.get_cached_model(model_path, classes_path, torch.device("cpu"))


class PredictHandler(BaseHTTPRequestHandler):
    def _send_json(self, code, payload):
        body = json.dumps(payload).encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def do_GET(self):
        if self.path == "/health":
            self._send_json(200, {"status": "ok"})
            return
        self._send_json(404, {"error": "Not found"})

    def do_POST(self):
        if self.path != "/predict":
            self._send_json(404, {"error": "Not found"})
            return
        try:
            length = int(self.headers.get("Content-Length", "0"))
            raw = self.rfile.read(length)
            data = json.loads(raw.decode("utf-8")) if raw else {}
            image_path = data.get("image_path")
            if not image_path:
                self._send_json(400, {"error": "image_path wajib diisi"})
                return
            result = predict.analyze_banana_image(image_path)
            self._send_json(200, result)
        except Exception as exc:
            self._send_json(500, {"error": f"Server AI gagal memproses: {exc}"})

    def log_message(self, format, *args):
        return


def main():
    host = os.environ.get("AI_HOST", "127.0.0.1")
    port = int(os.environ.get("AI_PORT", "5050"))
    warmup_model()
    server = ThreadingHTTPServer((host, port), PredictHandler)
    print(f"Banana AI inference server ready on http://{host}:{port}", flush=True)
    server.serve_forever()


if __name__ == "__main__":
    main()
