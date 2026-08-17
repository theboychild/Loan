p='c:/wamp64/www/Web/Current_State/admin/add_loan.php'
with open(p,'r',encoding='utf-8') as f:
    lines=f.readlines()
count=0
for i,l in enumerate(lines,1):
    # only consider inside php (stop at first '?>')
    if '<?php' in l or '<?=' in l:
        pass
    # we'll start from top until we hit '?>'

# find start and end of first <?php ... ?> block
s=''.join(lines)
start = s.find('<?php')
end = s.find('?>', start)
if start==-1:
    start=0
if end==-1:
    end=len(s)
php = s[start:end]
lines_php = php.splitlines()
count=0
for idx,line in enumerate(lines_php,1):
    opens=line.count('{')
    closes=line.count('}')
    count += opens-closes
    if opens or closes:
        print(f"L{idx}: +{opens} -{closes} => cum={count} | {line.strip()[:200]}")

print('\nFinal cumulative count:', count)
