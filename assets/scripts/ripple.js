document.addEventListener("click", function(e) {
    const ripple = document.createElement("div");
    ripple.className = "ripple";

    const x = e.pageX;
    const y = e.pageY;

    ripple.style.left = `${x}px`;
    ripple.style.top = `${y}px`;

    ripple.style.width = "20px";
    ripple.style.height = "20px";

    document.body.appendChild(ripple);

    ripple.addEventListener("animationend", () => {
        ripple.remove();
    });
});
