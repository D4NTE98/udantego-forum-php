const canvas = document.getElementById('birthday-canvas');
const ctx = canvas.getContext('2d');
let balloons = [];

function resizeCanvas() {
  canvas.width = window.innerWidth;
  canvas.height = window.innerHeight;
}
resizeCanvas();
window.addEventListener('resize', resizeCanvas);

function Balloon() {
  this.x = Math.random() * canvas.width;
  this.y = canvas.height + Math.random() * 100;
  this.size = 10 + Math.random() * 10;
  this.speed = 1 + Math.random() * 1.2;
  this.color = ['#ff4c4c', '#ffa500', '#4caf50', '#2196f3', '#9c27b0'][Math.floor(Math.random() * 5)];

  this.update = function() {
    this.y -= this.speed;
    if (this.y < -50) {
      this.y = canvas.height + Math.random() * 100;
      this.x = Math.random() * canvas.width;
    }
  };

  this.draw = function() {
    ctx.beginPath();
    ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
    ctx.fillStyle = this.color;
    ctx.fill();
  };
}

function loop() {
  ctx.clearRect(0, 0, canvas.width, canvas.height);
  if (balloons.length < 20) balloons.push(new Balloon());
  balloons.forEach(b => {
    b.update();
    b.draw();
  });
  requestAnimationFrame(loop);
}
loop();
