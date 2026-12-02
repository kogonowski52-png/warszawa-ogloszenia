import { createReadStream } from 'node:fs';
import { stat } from 'node:fs/promises';
import { createServer } from 'node:http';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../prototypes/', import.meta.url));
const port = Number(process.env.PROTOTYPE_PORT ?? 4173);
const host = process.env.PROTOTYPE_HOST ?? '127.0.0.1';
const prefix = '/ogloszenia/';
const mime = {
  '.html': 'text/html; charset=utf-8',
  '.css': 'text/css; charset=utf-8',
  '.js': 'text/javascript; charset=utf-8',
  '.svg': 'image/svg+xml',
  '.webp': 'image/webp',
  '.woff2': 'font/woff2',
  '.txt': 'text/plain; charset=utf-8',
};

const server = createServer(async (request, response) => {
  if (!['GET', 'HEAD'].includes(request.method)) {
    response.writeHead(405, { Allow: 'GET, HEAD' }).end();
    return;
  }
  try {
    const url = new URL(request.url, 'http://localhost');
    if (url.pathname === '/' || url.pathname === '/ogloszenia' || url.pathname === '/favicon.ico') {
      const redirect = url.pathname === '/favicon.ico' ? prefix + 'concept-a/logo.svg' : prefix;
      response.writeHead(302, { Location: redirect + url.search }).end();
      return;
    }
    const pathname = decodeURIComponent(url.pathname);
    if (!pathname.startsWith(prefix)) {
      response.writeHead(404).end();
      return;
    }
    const relative = pathname.slice(prefix.length);
    const file = path.resolve(root, pathname.endsWith('/') ? relative + 'index.html' : relative);
    const contentType = mime[path.extname(file)];
    if (!file.startsWith(root) || !contentType || !(await stat(file)).isFile()) {
      response.writeHead(404).end();
      return;
    }
    response.writeHead(200, {
      'Content-Type': contentType,
      'X-Content-Type-Options': 'nosniff',
      'X-Robots-Tag': 'noindex, nofollow',
      'Cache-Control': 'no-store',
    });
    if (request.method === 'HEAD') response.end();
    else createReadStream(file).on('error', () => response.destroy()).pipe(response);
  } catch (error) {
    response.writeHead(error instanceof URIError ? 400 : 404).end();
  }
});

server.listen(port, host, () => {
  console.log(`Prototypy Warszawa Usługi: http://${host}:${port}${prefix}`);
});
