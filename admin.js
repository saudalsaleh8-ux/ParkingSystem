var adminButton = document.getElementById("showReport");
var report = document.getElementById("adminReport");

adminButton.addEventListener("click", function() {

    var availableSpots =
        document.querySelectorAll(".available").length;

    var bookedSpots =
        document.querySelectorAll(".booked").length;

    report.textContent =
        "Parking Report | Available: " + availableSpots +
        " | Booked: " + bookedSpots;

});
