const canvas = document.getElementById('valentine-canvas');
const ctx = canvas.getContext('2d');
let hearts = [];

function resizeCanvas() {
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;
}
resizeCanvas();
window.addEventListener('resize', resizeCanvas);

function Heart() {
    this.x = Math.random() * canvas.width;
    this.y = -20;
    this.size = 12 + Math.random() * 8;
    this.speed = 1 + Math.random() * 2;
    this.alpha = 0.5 + Math.random() * 0.5;
    this.color = Math.random() > 0.5 ? '#ff4da6' : '#ff99cc';

    this.update = function() {
        this.y += this.speed;
        if (this.y > canvas.height) {
            this.y = -20;
            this.x = Math.random() * canvas.width;
        }
    };

    this.draw = function() {
        ctx.globalAlpha = this.alpha;
        ctx.font = this.size + "px Arial";
        ctx.fillStyle = this.color;
        ctx.fillText('❤', this.x, this.y);
        ctx.globalAlpha = 1;
    };
}

function loop() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    if (hearts.length < 80) {
        hearts.push(new Heart());
    }
    hearts.forEach(heart => {
        heart.update();
        heart.draw();
    });
    requestAnimationFrame(loop);
}
loop();