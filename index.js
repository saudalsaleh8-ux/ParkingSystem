var welcomeButton = document.getElementById("welcomeButton");
var welcomeMessage = document.getElementById("welcomeMessage");

welcomeButton.addEventListener("click", function() {

    welcomeMessage.textContent =
        "Welcome to Parking System! We are happy to have you.";

});
