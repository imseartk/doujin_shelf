"""Dedicated persistent manual browser. No page extraction."""
import asyncio
from aiohttp import web
import native_server


def fanza_site(url):
    if url != 'https://www.dmm.co.jp/kuji/':
        raise ValueError('Unsupported URL')
    return 'fanza'


class FanzaAgent(native_server.NativeAgent):
    async def handle(self, request):
        if (await request.json()).get('action') not in ('start', 'input', 'frame', 'close'):
            raise web.HTTPBadRequest(text='Unsupported action')
        return await super().handle(request)


if __name__ == '__main__':
    native_server.product_site = fanza_site
    native_server.NativeAgent = FanzaAgent
    asyncio.run(native_server.main())
