//
///* ==== Footer Contact Email ========= */
//

$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
});


/* ==== Footer Contact Email ========= */

function f_email_send() {
    var formData = $('#footer_contact').serialize();


    var sender_name = $("#name1").val();
    var sender_email = $("#email1").val();
    var sender_message = $("#message1").val();
    sender_email = validateEmail(sender_email);

    if (!sender_name) {
        $('#name1').css('border', '1px solid red');
        return false;
    }
    if (!sender_email) {
        $('#email1').css('border', '1px solid red');
        return false;
    }
    if (!sender_message) {
        $('#message1').css('border', '1px solid red');
        return false;
    }


    if (sender_name && sender_email && sender_message) {

        $.ajax({

            url: 'f_contact',
            type: "POST",
            dataType: 'json',
            cache: false,
            data: formData,
            beforeSend: function () {
                $('#footer_status').html('Loading...');
            },
            success: function (jsonRespond) {


                $('#footer_status').html(jsonRespond.success);


                setTimeout(function () {
                    $('.f_success').fadeOut('slow');
                    document.getElementById("footer_contact").reset();
                }, 4000);

            }
        });
        return false;
    }

}


function contact_email_send() {
    var formData = $('#contact').serialize();


    var sender_name = $("#name").val();
    var sender_email = $("#email_address").val();


    var sender_message = $("#message").val();
    var sender_phone = $("#phone").val();
    sender_email = validateEmail(sender_email);

    if (!sender_name) {
        $('#name').css('border', '1px solid red');
        return false;
    }
    if (!sender_email) {
        $('#email_address').css('border', '1px solid red');
        return false;
    }
    if (!sender_message) {
        $('#message').css('border', '1px solid red');
        return false;
    }


    if (sender_name && sender_email && sender_message) {

        $.ajax({

            url: 'contact_mail',
            type: "POST",
            dataType: 'json',
            cache: false,
            data: formData,
            beforeSend: function () {
                $('#send_status').html('Loading...');
            },
            success: function (jsonRespond) {


                $('#send_status').html(jsonRespond.success);


                setTimeout(function () {
                    $('.f_success').fadeOut('slow');
                    document.getElementById("contact").reset();
                }, 4000);

            }
        });
        return false;
    }

}


function validateEmail(email) {
    var re = /^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
    if (re.test(email)) {
        return re.test(email);
    } else {
        alert('Please enter valid email address');
    }

}


$(function () {
    $('#bottomTotop a[href*="#"]:not([href="#"])').click(function () {
        if (location.pathname.replace(/^\//, '') == this.pathname.replace(/^\//, '') && location.hostname == this.hostname) {
            var target = $(this.hash);
            target = target.length ? target : $('[name=' + this.hash.slice(1) + ']');
            if (target.length) {
                $('html, body').animate({
                    scrollTop: target.offset().top
                }, 2000);
                return false;
            }
        }
    });
});

$(window).scroll(function () {
    var sticky = $('#bottomTotop'),
        scroll = $(window).scrollTop();

    if (scroll >= 900) {
        sticky.fadeIn('slow');
    } else {
        sticky.fadeOut('slow');
    }
});


$("document").ready(function ($) {

    $('.marquee').css('visibility', 'visible');
    $('.running-txt .marquee').css('display', 'block');
    $('.up_marquee').css('visibility', 'visible');
    $('.events .up_marquee ').css('visibility', 'visible');
    $('.marquee').marquee({
        pauseOnHover: true,
        duration: 15000,
        allowCss3Support: true,
        css3easing: 'linear',

    });
    $('.up_marquee').marquee({
        pauseOnHover: true,
        duration: 15000,
        direction: 'up',
    });


    $("#testimonials-carousel").carousel({
        interval: 80000
    });


    if ($("nav .dropdown-menu li").hasClass("active")) {
        $("nav .dropdown-menu li.active").parent().parent().addClass('active');

    }


});
 
 
 
