var parkingButton = document.getElementById("checkParking");
var parkingMessage = document.getElementById("parkingMessage");

parkingButton.addEventListener("click", function() {

    var availableSpots = document.querySelectorAll(".available").length;
    var bookedSpots = document.querySelectorAll(".booked").length;

    parkingMessage.textContent =
        "Available Spots: " + availableSpots +
        " | Booked Spots: " + bookedSpots;

});
