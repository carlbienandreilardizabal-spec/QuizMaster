// QUIZ TIMER
let timeLeft = typeof quizTime !== "undefined" ? quizTime * 60 : 0;

function startTimer(duration) {
    let timer = duration;
    const display = document.getElementById('timer');

    const interval = setInterval(function () {
        let minutes = parseInt(timer / 60, 10);
        let seconds = parseInt(timer % 60, 10);

        display.textContent = minutes + ":" + (seconds < 10 ? "0" : "") + seconds;

        if (--timer < 0) {
            clearInterval(interval);
            alert("⏰ Time's up! Auto submitting...");
            document.querySelector("form").submit();
        }
    }, 1000);
}

function toggleQuestionType() {
    const type = document.getElementById("questionType").value;

    document.getElementById("multiple_choice").style.display = "none";
    document.getElementById("true_false").style.display = "none";
    document.getElementById("identification").style.display = "none";
    document.getElementById("essay").style.display = "none";

    if(type){
        document.getElementById(type).style.display = "block";
    }
}

document.addEventListener("DOMContentLoaded", function () {

    if (typeof quizLabels !== "undefined" && typeof quizData !== "undefined") {

        const ctx = document.getElementById('quizChart');

        if (ctx) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: quizLabels,
                    datasets: [{
                        label: 'Students Taken',
                        data: quizData,
                        backgroundColor: '#4c1d95',
                        borderColor: '#facc15',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            labels: { color: "white" }
                        }
                    },
                    scales: {
                        x: {
                            ticks: { color: "white" }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: { color: "white" }
                        }
                    }
                }
            });
        }

    }

});