import re

with open('app/Views/default/unified_left_menu.php', 'r', encoding='utf-8') as f:
    content = f.read()

# Remove commented-out blocks first
content_no_comments = re.sub(r'<!--.*?-->', '', content, flags=re.DOTALL)

# Find all site_url occurrences with line numbers
lines = content_no_comments.splitlines()
url_occurrences = {}
for i, line in enumerate(lines, 1):
    matches = re.findall(r"site_url\(['\"]([^'\"]+)['\"]\)", line)
    for url in matches:
        if url not in url_occurrences:
            url_occurrences[url] = []
        url_occurrences[url].append(i)

# Report duplicates
duplicates = {url: lines_list for url, lines_list in url_occurrences.items() if len(lines_list) > 1}

if duplicates:
    print(f"Found {len(duplicates)} duplicate URL(s):\n")
    for url, line_nums in sorted(duplicates.items()):
        print(f"  URL: {url}")
        print(f"  Appears on lines: {line_nums}")
        for ln in line_nums:
            actual_line = content.splitlines()[ln-1].strip()
            print(f"    Line {ln}: {actual_line[:120]}")
        print()
else:
    print("No duplicates found!")
