"""Read the owner's four calibration products. Never click or write shop data."""
import asyncio
import json
from aiohttp import ClientSession, UnixConnector

PRODUCTS = ['ZHORO98795', 'ZHORE280370', 'ZHORE141557', 'ZHORE48804']


async def main():
    token = None
    async with ClientSession(connector=UnixConnector(path='/run/doujin-shop-browser/agent.sock')) as client:
        async def call(payload):
            async with client.post('http://localhost/command', json=payload) as response:
                if response.status != 200:
                    raise RuntimeError('Browser HTTP ' + str(response.status))
                return await response.json()
        try:
            for code in PRODUCTS:
                state = await call({'action':'start','url':'https://www.suruga-ya.jp/product/detail/'+code,'token':token})
                token = state['token']
                for _ in range(6):
                    await asyncio.sleep(5)
                    data = await call({'action':'read','token':token,'generation':state['generation']})
                    if 'snapshot' in data:
                        break
                snapshot = data.get('snapshot')
                if not snapshot:
                    print(json.dumps({'product':code,'status':'dom_pending'}), flush=True)
                    break
                proc = await asyncio.create_subprocess_exec('php','-r',
                    "require '/var/www/html/doujin/app/Libraries/ShopProductReader.php'; require '/var/www/html/doujin/app/Libraries/SurugaSnapshotReader.php'; $d=json_decode(stream_get_contents(STDIN),true); echo json_encode((new App\\Libraries\\SurugaSnapshotReader())->parse($d,$d['url'],'駿河屋本館'));",
                    stdin=asyncio.subprocess.PIPE,stdout=asyncio.subprocess.PIPE)
                output,_ = await proc.communicate(json.dumps(snapshot).encode())
                result=json.loads(output)
                print(json.dumps({'product':code,'version':snapshot.get('schemaVersion'),'result':result},ensure_ascii=False),flush=True)
                if result['status'] not in ('available','unavailable'):
                    break
                if code=='ZHORE48804' and result['status']=='unavailable':
                    state=await call({'action':'start','token':token,'url':'https://www.suruga-ya.jp/product/other/'+code})
                    await asyncio.sleep(8)
                    data=await call({'action':'read','token':token,'generation':state['generation']})
                    print(json.dumps({'product':code,'other_snapshot':data.get('snapshot',{}).get('suruga',{}),'dom_pending':data.get('dom_pending',False)},ensure_ascii=False),flush=True)
        finally:
            if token:
                await call({'action':'close','token':token})


if __name__=='__main__':
    asyncio.run(main())
