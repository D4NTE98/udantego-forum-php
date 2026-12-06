const enableSound = false;

if (enableSound) {
    const ghostSound = new Audio('assets/sounds/ghost-sound.mp3');
    setInterval(() => {
        ghostSound.play();
    }, 15000);
}

document.addEventListener("DOMContentLoaded", () => {
    const overlay = document.getElementById("halloween-overlay");

    function createGhost() {
        const ghost = document.createElement("img");
        ghost.src = "assets/img/ghost.png";
        ghost.classList.add("halloween-ghost");
        ghost.style.top = `${Math.random() * 70 + 10}%`; 
        overlay.appendChild(ghost);

        setTimeout(() => ghost.remove(), 10000); 
    }

    function createSpider() {
        const spider = document.createElement("img");
        spider.src = "assets/img/spider.png";
        spider.classList.add("halloween-spider");
        spider.style.left = `${Math.random() * 90}%`;
        overlay.appendChild(spider);

        setTimeout(() => spider.remove(), 8000);
    }

    function createPumpkin() {
        const pumpkin = document.createElement("img");
        pumpkin.src = "assets/img/pumpkin.png";
        pumpkin.classList.add("halloween-pumpkin");
        pumpkin.style.left = `${Math.random() * 90}%`;
        overlay.appendChild(pumpkin);

        setTimeout(() => pumpkin.remove(), 6000);
    }

    setInterval(createGhost, 6000);  
    setInterval(createSpider, 9000);  
    setInterval(createPumpkin, 7000); 
});
