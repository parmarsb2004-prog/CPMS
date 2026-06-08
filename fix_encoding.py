import re

file_path = r"c:\xampp\htdocs\UVPCE\index.html"

# Read the file
with open(file_path, 'r', encoding='utf-8') as f:
    content = f.read()

# Map of garbled sequences to correct characters
replacements = {
    # Em dash and en dash
    '\u00e2\u0080\u0093': '\u2013',  # en dash (–)
    '\u00e2\u0080\u0094': '\u2014',  # em dash (—)
    # Bullet
    '\u00e2\u0080\u00a2': '\u2022',  # bullet (•)
    # Right arrow
    '\u00e2\u0086\u0092': '\u2192',  # right arrow (→)
    # Star
    '\u00e2\u00ad\u0090': '\u2b50',  # star (⭐) - may need adjustment
    # Red heart
    '\u00e2\u009d\u00a4\u00ef\u00b8\u008f': '\u2764\ufe0f',  # red heart (❤️)
    '\u00e2\u009d\u00a4': '\u2764',  # red heart without variation selector
    # Emojis (4-byte UTF-8 sequences misinterpreted)
    '\u00f0\u009f\u008c\u0099': '\U0001F319',  # crescent moon 🌙
    '\u00f0\u009f\u008e\u0089': '\U0001F389',  # party popper 🎉
    '\u00f0\u009f\u0091\u00a8\u00e2\u0080\u008d\u00f0\u009f\u0092\u00bc': '\U0001F468\u200D\U0001F4BC',  # man office worker 👨‍💼
    '\u00f0\u009f\u008e\u0093': '\U0001F393',  # graduation cap 🎓
    '\u00f0\u009f\u008f\u00a2': '\U0001F3E2',  # office building 🏢
    '\u00f0\u009f\u00a4\u0096': '\U0001F916',  # robot 🤖
    '\u00f0\u009f\u0093\u00a1': '\U0001F4E1',  # satellite antenna 📡
    '\u00f0\u009f\u00a7\u00a0': '\U0001F9E0',  # brain 🧠
    '\u00f0\u009f\u0093\u00a5': '\U0001F4E5',  # inbox tray 📥
    '\u00f0\u009f\u0093\u008a': '\U0001F4CA',  # bar chart 📊
    '\u00f0\u009f\u0093\u00b1': '\U0001F4F1',  # mobile phone 📱
}

# Apply replacements
for garbled, correct in replacements.items():
    if garbled in content:
        print(f"Found and replacing: {repr(garbled)} -> {correct}")
        content = content.replace(garbled, correct)

# Also handle the star characters which may be encoded differently
# Check what the actual bytes are for the star pattern
star_patterns = [
    '\u00e2\u00ad\u0090',  # ⭐ attempt 1
    '\u00e2\u00ad',        # partial star
]

# Write the fixed content
with open(file_path, 'w', encoding='utf-8') as f:
    f.write(content)

print("\nDone! File has been fixed.")

# Verify
with open(file_path, 'r', encoding='utf-8') as f:
    lines = f.readlines()

for i, line in enumerate(lines, 1):
    if '<title>' in line:
        print(f"Line {i}: {line.strip()}")
    if 'role-title' in line:
        print(f"Line {i}: {line.strip()}")
    if 'testi-stars' in line:
        print(f"Line {i}: {line.strip()[:80]}...")
