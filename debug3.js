const fs = require('fs');

const filePath = 'c:\\xampp\\htdocs\\UVPCE\\index.html';
const text = fs.readFileSync(filePath, 'utf8');

// Find role-icon content and dump char codes
const searches = ['role-icon', 'feature-icon-box icon-pink', 'feature-icon-box icon-sky', 'feature-icon-box icon-orange', 'ticker-content'];

for (const search of searches) {
  const idx = text.indexOf(search);
  if (idx >= 0) {
    // Find the > after the class attribute
    const closeTag = text.indexOf('>', idx);
    if (closeTag >= 0) {
      const snippet = text.substring(closeTag + 1, closeTag + 20);
      process.stdout.write(search + ': ');
      for (let i = 0; i < Math.min(snippet.length, 15); i++) {
        const c = snippet.charCodeAt(i);
        if (c > 127) {
          process.stdout.write('U+' + c.toString(16).toUpperCase().padStart(4, '0') + ' ');
        } else if (c === 60) {
          break; // < tag start
        }
      }
      console.log(' -> "' + snippet.substring(0, 10) + '"');
    }
  }
}

// Also check the party popper in ticker
const tickerIdx = text.indexOf('ticker-content');
if (tickerIdx >= 0) {
  const tickerClose = text.indexOf('>', tickerIdx);
  const tickerSnip = text.substring(tickerClose + 1, tickerClose + 40);
  process.stdout.write('Ticker start chars: ');
  for (let i = 0; i < Math.min(tickerSnip.length, 20); i++) {
    const c = tickerSnip.charCodeAt(i);
    process.stdout.write('U+' + c.toString(16).toUpperCase().padStart(4, '0') + ' ');
  }
  console.log();
  console.log('Ticker: "' + tickerSnip + '"');
}
