<?php
// Morse-Code Mapping
$morseCodeMap = [
    'A' => '.-',    'B' => '-...',  'C' => '-.-.', 'D' => '-..',
    'E' => '.',     'F' => '..-.',  'G' => '--.',  'H' => '....',
    'I' => '..',    'J' => '.---',  'K' => '-.-',  'L' => '.-..',
    'M' => '--',    'N' => '-.',    'O' => '---',  'P' => '.--.',
    'Q' => '--.-',  'R' => '.-.',   'S' => '...',  'T' => '-',
    'U' => '..-',   'V' => '...-',  'W' => '.--',  'X' => '-..-',
    'Y' => '-.--',  'Z' => '--..',
    '0' => '-----', '1' => '.----','2' => '..---','3' => '...--',
    '4' => '....-', '5' => '.....','6' => '-....','7' => '--...',
    '8' => '---..', '9' => '----.',
    '.' => '.-.-.-', ',' => '--..--','?' => '..--..','!' => '-.-.--',
    ':' => '---...', ';' => '-.-.-.','/' => '-..-.', '-' => '-....-',
    "'" => '.----.','"' => '.-..-.','(' => '-.--.',')' => '-.--.-',
    '&' => '.-...', '=' => '-...-', '+' => '.-.-.', '@' => '.--.-.',
    ' ' => '/' // Leerzeichen als Slash
];
$textMap = array_flip($morseCodeMap);

$input = $_POST['input'] ?? '';
$action = $_POST['action'] ?? '';
$sequence = [];
$result = '';

if ($input && $action === 'text2morse') {
    $text = strtoupper($input);
    $morseArr = [];
    $letters = str_split($text);

    foreach ($letters as $i => $char) {
        if ($char === ' ') {
            $morseArr[] = '/';
            continue;
        }
        $code = $morseCodeMap[$char] ?? '';
        $morseArr[] = $code;
    }
    $result = implode(' ', $morseArr);

    $letterIndex = 0;
    foreach ($morseArr as $sym) {
        $char = $letters[$letterIndex] ?? '';
        if($char === ' ') {
            $sequence[] = ['type'=>'dash','duration'=>600,'char'=>' '];
            $letterIndex++;
            continue;
        }
        foreach(str_split($sym) as $s){
            $sequence[] = ['type'=>$s=='.'?'dot':'dash','duration'=>$s=='.'?300:600,'char'=>$char];
        }
        $sequence[] = ['type'=>'letter-space','duration'=>300,'char'=>$char];
        $letterIndex++;
    }

} elseif ($input && $action === 'morse2text') {
    $symbols = preg_split('/\s+/', trim($input));
    foreach ($symbols as $sym) {
        if($sym==='/' || $sym==='') {
            $sequence[] = ['type'=>'space','duration'=>600,'char'=>' '];
            continue;
        }
        $letter = $textMap[$sym] ?? '?';
        foreach(str_split($sym) as $s){
            $sequence[] = ['type'=>$s=='.'?'dot':'dash','duration'=>$s=='.'?300:600,'char'=>$letter];
        }
        $sequence[] = ['type'=>'letter-space','duration'=>300,'char'=>$letter];
    }

    $decoded = '';
    foreach($symbols as $sym){
        if($sym==='/' || $sym==='') { $decoded.=' '; continue; }
        $decoded .= $textMap[$sym] ?? '?';
    }
    $result = $decoded;
}

$sequenceJson = json_encode($sequence);
?>

<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<title>Spacige Morse-Code Animation</title>
<style>
body { 
    font-family:'Orbitron',sans-serif; 
    background:#0f0f1f; 
    padding:2em; 
    text-align:center; 
    color:#fff;
}
h1 { margin-bottom:1em; color:#0ff; text-shadow:0 0 8px #0ff, 0 0 20px #0ff;}
form { margin-bottom:2em; }
textarea { width:400px; height:70px; padding:0.5em; font-size:1em; border-radius:6px; border:1px solid #0ff; background:#111; color:#0ff; outline:none; }
button { padding:0.6em 1.2em; margin:0 0.5em; border:none; border-radius:5px; background:#0ff; color:#111; font-weight:bold; cursor:pointer; transition:0.3s; text-transform:uppercase; letter-spacing:1px; }
button:hover { background:#08f; box-shadow:0 0 10px #0ff,0 0 20px #08f; transform:scale(1.05);}
.morse-visual { display:flex; justify-content:center; gap:10px; flex-wrap:wrap; margin-top:1em; min-height:60px; align-items:center; }
.dot, .dash { opacity:0.2; display:inline-block; border-radius:50%; margin:0 3px; box-shadow:0 0 5px #0ff, 0 0 15px #08f; }
.dot { width:18px; height:18px; background:#0ff; }
.dash { width:45px; height:18px; background:#ff0; border-radius:8px; }
.active { opacity:1; box-shadow:0 0 20px #ff0,0 0 40px #ff0,0 0 60px #ff0; transform:scale(1.3); transition: all 0.15s; }
.current-char { font-size:2em; font-weight:bold; margin-top:20px; color:#0ff; text-shadow:0 0 8px #0ff,0 0 20px #08f;}
.result-box { font-size:1.4em; margin-top:20px; color:#0ff; text-shadow:0 0 6px #0ff;}
</style>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500&display=swap" rel="stylesheet">
</head>
<body>

<h1>🚀 Spacige Morse-Code Animation 🚀</h1>

<form method="post">
    <textarea name="input" placeholder="Text oder Morse-Code eingeben"><?= htmlspecialchars($input) ?></textarea><br>
    <button type="submit" name="action" value="text2morse">Text → Morse</button>
    <button type="submit" name="action" value="morse2text">Morse → Text</button>
</form>

<?php if($result): ?>
<div class="result-box">
    <strong>Ergebnis:</strong> <?= htmlspecialchars($result) ?>
</div>
<div class="current-char" id="currentChar">&nbsp;</div>
<div class="morse-visual" id="morseVisual"></div>

<script>
const sequence = <?= $sequenceJson ?>;
const container = document.getElementById('morseVisual');
const currentChar = document.getElementById('currentChar');

sequence.forEach(item => {
    item.element = document.createElement('div');
    if(item.type==='dot') item.element.className='dot';
    else if(item.type==='dash') item.element.className='dash';
    else if(item.type==='letter-space'||item.type==='space'){
        item.element.style.width = item.duration/5 + 'px';
        item.element.style.height='2px';
    }
    container.appendChild(item.element);
});

let current = 0;
let decodedText = '';
function playMorse(){
    if(current>=sequence.length) return;
    const item = sequence[current];

    if(item.type==='dot'||item.type==='dash'){
        item.element.classList.add('active');
        setTimeout(()=>{
            item.element.classList.remove('active');
            current++;
            playMorse();
        }, item.duration);
    } else {
        if(item.type==='letter-space'||item.type==='space'){
            if(item.char && item.char!==' ') decodedText += item.char;
            else if(item.type==='space') decodedText += ' ';
            currentChar.textContent = decodedText;
        }
        setTimeout(()=>{
            current++;
            playMorse();
        }, item.duration);
    }
}
playMorse();
</script>
<?php endif; ?>

</body>
</html>
