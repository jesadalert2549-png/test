const fs = require('fs');
const p = 'beluga/views/layouts/marketplace-nav.php';
let c = fs.readFileSync(p, 'utf8');
const needle = '<div class="w-full max-w-7xl mx-auto px-3 sm:px-6 py-1.5 flex items-center gap-2 sm:gap-3 text-xs sm:text-[13px]">';
const repl = '<div class="announcement-bar-inner w-full max-w-7xl mx-auto px-3 sm:px-6 py-1.5 flex items-center gap-2 sm:gap-3 text-xs sm:text-[13px]">';
console.log('needle found:', c.includes(needle));
if (c.includes(needle)) {
    c = c.replace(needle, repl);
    fs.writeFileSync(p, c, 'utf8');
    console.log('replaced');
}
