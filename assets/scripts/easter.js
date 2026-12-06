const canvas = document.getElementById('easter-canvas');
const ctx = canvas.getContext('2d');
let eggs = [];

function resizeCanvas() {
  canvas.width = window.innerWidth;
  canvas.height = window.innerHeight;
}
resizeCanvas();
window.addEventListener('resize', resizeCanvas);

function Egg() {
  this.x = Math.random() * canvas.width;
  this.y = -20;
  this.size = 20 + Math.random() * 10;
  this.speed = 1 + Math.random() * 1.5;
  this.img = new Image();
  this.img.src = "assets/img/easter-egg" + (Math.floor(Math.random() * 3) + 1) + ".png";

  this.update = function() {
    this.y += this.speed;
    if (this.y > canvas.height) {
      this.y = -20;
      this.x = Math.random() * canvas.width;
    }
  };

  this.draw = function() {
    ctx.drawImage(this.img, this.x, this.y, this.size, this.size);
  };
}

function loop() {
  ctx.clearRect(0, 0, canvas.width, canvas.height);
  if (eggs.length < 40) eggs.push(new Egg());
  eggs.forEach(e => {
    e.update();
    e.draw();
  });
  requestAnimationFrame(loop);
}
loop();