$(document).ready(function() {

    jQuery.extend(jQuery.validator.messages, {
        required: "Por favor, complete el campo.",
        remote: "Por favor, corrija este campo.",
        email: "Por favor, ingrese una direcci?n de email v?lida.",
        url: "Por favor, ingrese una URL v?lida.",
        date: "Por favor, ingrese una fecha v?lida.",
        dateISO: "Por favor, ingrese una fecha v?lida (ISO).",
        number: "Por favor, ingrese un n?mero v?lido",
        digits: "Por favor, ingrese solo d?gitos.",
        creditcard: "Por favor, ingrese un n?mero de tarjeta de cr?dito v?lido.",
        equalTo: "Por favor, ingrese nuevamente el mismo valor.",
        accept: "Por favor, ingrese un valor con extensi?n v?lida.",
        maxlength: jQuery.validator.format("Por favor, ingrese {0} o menos caracteres."),
        minlength: jQuery.validator.format("Por favor, ingrese al menos {0} caracteres."),
        rangelength: jQuery.validator.format("Por favor, ingrese un texto de entre {0} y {1} caracteres."),
        range: jQuery.validator.format("Por favor, ingrese un valor entre {0} y {1}."),
        max: jQuery.validator.format("Por favor, ingrese un valor menor o igual que {0}."),
        min: jQuery.validator.format("Por favor, ingrese un valor mayor o igual que {0}.")
    });

    jQuery.validator.addMethod(
        "mi_fecha", function (value, element) {
                var bits = value.match( /([0-9]+)/gi ), str;
                if ( ! bits ) return this.optional(element) || false;
                str = bits[ 1 ] + "/" + bits[ 0 ] + "/" + bits[ 2 ];
                if (!bits[2] || bits[2].length != 4) return false;
                return this.optional(element) || !/Invalid|NaN/.test(new Date( str ));
        },
        "Por favor, ingrese una fecha con formato dd/mm/aaaa"
    );

    jQuery.validator.addMethod(
        "inicial_deslizador", function (value, element) {
			if( $(element).rules().required || false){
				return $(element).parent().parent().find("[name*='num_']").val() != '';
			}
			return true;  
        },
        "Por favor, ingrese un valor"
    );

    jQuery.validator.addClassRules({
        val_fecha : { mi_fecha : true }
    });

    jQuery.validator.addMethod(
        "mi_telefono", function (value, element) {
            let bits = value.match( /^[\+]?[0-9]{2,4}[\s]([0-9]{2,5}|\([0-9]{2,5}\))[\s]([0-9][\s,-]?){4,10}$/gi );
            if ( ! bits ) return this.optional(element) || false;

            return ( bits == value );
        },
        "Por favor, ingrese un n?mero de tel?fono v?lido. Formato ej.: +54 (999) 9999999999"
    );

    jQuery.validator.addClassRules({
        val_telefono : { mi_telefono : true }
    });

    var permitirGuardado = false;
    
    $('button[type="submit"]').on('mousedown', function(e) {
        var botonName = $(this).attr('name');
        permitirGuardado = (botonName === 'guardar');
    });

	$('#formulario').validate({
	        errorClass: "text-danger",
	        errorPlacement: function(error, element) {
				console.log(element.parent().siblings());
				if (element.is(':checkbox')) {
					error.appendTo(element.parent().parent().siblings('.mensaje').children('.invalid-feedback').first());
				} else if(element.is("input[type=range]")) {
					error.appendTo(element.parent().siblings('.invalid-feedback').first());
				} else if(element.is("input[type=radio]")) {
					error.appendTo(element.parent().siblings('.mensaje').children('.invalid-feedback').first());
				}
				
				else{
	            	error.appendTo(element.siblings('.invalid-feedback').first());
				}
	        },
			errorClass: "is-invalid",
	        validClass: "is-valid",
	        ignore: [],
	        showErrors: function(errorMap, errorList) {
	            var mensaje = '';
	            var cantidad_invalidos = $('input .is-invalid').length;
	            
	            if (cantidad_invalidos > 0) {
	                if (cantidad_invalidos == 1) {
	                    mensaje = "<label>Existe una pregunta que necesita ser revisada, por favor corríjala antes de terminar.</label>";
	                }else {
	                    mensaje = "<label>Existen preguntas que necesitan ser revisadas, por favor corríjalas antes de terminar.</label>";
	                }

	                $(".resumen-errores").show();
	                $(".resumen-errores").html(mensaje);
	            } else {
	                $(".resumen-errores").hide();
	            }

	            this.defaultShowErrors();
	        }			,
			highlight: function(element, errorClass, validClass) {
			    if (element.type === "checkbox") {
			      // Pinta de rojo TODOS los labels/inputs del mismo grupo 'name'
			      $(`input[name="${element.name}"]`).each(function() {
			        $(this).addClass(errorClass).removeClass(validClass);
			        $(this).next("label").addClass("is-invalid-text").removeClass("is-valid-text");
			      });
			    } else {
			      $(element).addClass(errorClass).removeClass(validClass);
			    }
			  },
			 unhighlight: function(element, errorClass, validClass) {
			    if (element.type === "checkbox") {
			      // Remueve la clase de error en TODOS los del grupo cuando el grupo cumple la regla
			      $(`input[name="${element.name}"]`).each(function() {
			        $(this).removeClass(errorClass).addClass(validClass);
			        $(this).next("label").removeClass("is-invalid-text");
			        
			        // Pinta de verde SOLO los marcados
			        if ($(this).is(":checked")) {
			          $(this).next("label").addClass("is-valid-text");
			        } else {
			          $(this).next("label").removeClass("is-valid-text");
			        }
			      });
			    } else {
			      $(element).removeClass(errorClass).addClass(validClass);
			    }
			  }
	    });

});
       