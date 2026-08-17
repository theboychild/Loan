import sys
p='c:/wamp64/www/Web/Current_State/admin/add_loan.php'
s=open(p,'r',encoding='utf-8').read()
# count braces only inside <?php ... ?> blocks
import re
php_blocks=re.findall(r'<\?php(.*?)\?>',s,flags=re.S)
if not php_blocks:
    print('No <?php blocks found - entire file may be PHP')
    php_blocks=[s]
for i,b in enumerate(php_blocks,1):
    opens=b.count('{')
    closes=b.count('}')
    print(f'PHP block {i}: opens={opens} closes={closes} diff={opens-closes}')
    # show first 200 chars
    print(b[:200])
sys.exit(0)
