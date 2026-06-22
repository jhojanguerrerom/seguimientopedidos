(function () {
    "use strict";
    angular.module("seguimientopedidos").controller("GestionsoportegponCtrl", GestionsoportegponCtrl);
    GestionsoportegponCtrl.$inject = ["$scope", "$rootScope", "services", "$route", "$sce", "$cookies", "$location", "$timeout"];

    function GestionsoportegponCtrl($scope, $rootScope, services, $route, $sce, $cookies, $location, $timeout) {
        $scope.isSoporteGponFromField = false;
        $scope.isSoporteGponFromIntranet = false;
        $scope.isLoadingData = true;
        $scope.dataSoporteGpon = [];

        init()

        function init() {
            datosGpon();
            datosEtb();
        }

        function datosGpon() {
          services
              .myService('', 'soporteGponCtrl.php', 'datosGpon')
              .then(function (data) {
                  console.log("datosGpon", data.data.data)
                  
                  if (data.data.state) {
                      // Formateamos las tipificaciones antes de pasarlas al scope
                      $scope.dataGpon = data.data.data.map(function(item) {
                          if (!item.tipificaciones) {
                              item.tipificaciones = [];
                          } else if (typeof item.tipificaciones === 'string') {
                              // Si viene separado por comas desde la BD, lo volvemos array
                              item.tipificaciones = item.tipificaciones.split(','); 
                          }
                          return item;
                      });
                      $scope.Items = data.data.counter;
                  }
              })
              .catch((err) => {
                  console.log(err);
              });
      }

        function datosEtb() {
            services
                .myService('', 'soporteGponCtrl.php', 'datosEtb')
                .then(function (data) {
                    console.log(data.data.data)

                    if (data.data.data.length > 0) {
                        if (data.data.state) {
                            $scope.dataEtb = data.data.data;
                            $scope.Items1 = data.data.counter;
                            $scope.tipificaciones = data.data.data[0].respuesta_tipificaciones
                        }
                    }
                })
                .catch((err) => {
                    console.log(err);
                });
        }

        $scope.recargaGpon = () => {
            datosGpon();
        }

        $scope.recargaEtb = () => {
            datosEtb();
        }

        $scope.contadorGpon = () => {
            let counter = $scope.datacount;
            let x = [];
            let finalizado = $scope.finalizado;
            let devuelto = $scope.devuelto;
            let incompleto = $scope.incompleto;
            let sinrespuesta = $scope.sinrespuesta;
            var tabla = '<table class="table table-striped small">' +
                '<thead>' +
                '<tr>' +
                '<th>Login Analista</th>' +
                '<th>Cantidad Marcadas</th>' +
                '</tr>' +
                '</thead>' +
                '<tbody>';

            for (var i = 0; i < counter.length; i++) {
                tabla += '<tr>' +
                    '<td class="filterable-cell"><i class="fa fa-user" aria-hidden="true"></i>  ' + counter[i]['login'] + '</td>' +
                    '<td class="filterable-cell">  ' + counter[i]['Conteo'] + '</td>' +
                    '</tr>';
            }
            tabla += '</tbody>' +
                '</table>' +
                '<div style="text-align: center"><b>Detalles hoy</b></div>' +
                '<ul style="list-style: none;">' +
                '<li>' +
                '<span class="label label-success">Finalizados: ' + finalizado + '</span>' +
                '</li>' +
                '<li>' +
                '<span class="label label-warning">Devueltos al técnico: ' + devuelto + '</span>' +
                '</li>' +
                '<li>' +
                '<span class="label label-danger">Incompletos: ' + incompleto + '</span>' +
                '</li>' +
                '<li>' +
                '<span class="label label-info">Sin respuesta: ' + sinrespuesta + '</span>' +
                '</li>' +
                '</ul>';
            $scope.contadorGpon = $sce.trustAsHtml(tabla);
        }

        // Asignación limpia del objeto seleccionado para el Modal nativo HTML
        $scope.ver_masss = (data) => {
            $scope.dataModal = data;
        }

        $scope.marcarEngestionGpon = (data) => {
            services
                .marcarEngestionGpon(data, $rootScope.galletainfo)
                .then(function (data) {
                    if (data.data.state == 99) {
                        swal({
                            type: "error",
                            title: data.data.title,
                            text: data.data.msg,
                            timer: 4000,
                        }).then(function () {
                            $cookies.remove("usuarioseguimiento");
                            $location.path("/");
                            $rootScope.galletainfo = undefined;
                            $rootScope.permiso = false;
                            $route.reload();
                        });
                    } else if (data.data.state == 1) {
                        if (data.data.alerta === 'TRUE' && data.data.msj === 'El pedido se encuentra bloqueado') {
                            swal({
                                type: "warning",
                                title: "Atención",
                                text: "esta tarea ha ingresado mas de una vez a este modulo, por favor validar la solicitud en detalle, observaciones, interacción(es) anterior(es) para evitar que ingrese de nuevo. si crees pertinente escala a tu supervisor",
                                showCancelButton: false,
                                confirmButtonText: "Aceptar",
                            }).then(() => {
                                if (data.data.msj === "El pedido se encuentra bloqueado") {
                                    $timeout(function () {
                                        mostrarSweetAlert();
                                    }, 600000);
                                }
                                swal({
                                    title: "muy Bien",
                                    type: "success",
                                    text: data.data.msj,
                                    timer: 4000,
                                }).then(function () {
                                    init();
                                })
                            })
                        } else {
                            swal({
                                title: "muy Bien",
                                type: "success",
                                text: data.data.msj,
                                timer: 4000,
                            }).then(function () {
                                init();
                            })
                        }
                    } else if (data.data.state == 0) {
                        swal({
                            title: "Ops...",
                            type: "info",
                            text: data.data.msj,
                            timer: 4000,
                        })
                    }
                })
                .catch((err) => console.log(err));
        };

        $scope.abreTipificacion = (id) => {
            var el = document.getElementById("optionTipificacion_" + id);
            el.style.display = el.style.display == "none" ? "block" : "none";
        };

        $scope.gestionarSoporteGpon = async (data, id_firebase) => {
            
            console.log("data",data);

            let id_soporte = data.id_soporte;
            console.log("id_soporte",id_soporte);

            let tipificacion = $("#tipificacion" + id_soporte).val();
            let tipificaciones = $("#tipificaciones" + id_soporte).val();

            const {value: observacion} = await Swal({
                title: "Gestión Soporte GPON",
                input: "textarea",
                inputPlaceholder: "Gestion...",
                inputAttributes: {
                    "aria-label": "Gestion",
                },
                showCancelButton: true,
            });

            if (observacion) {
                Swal("Cargando...");

                if (tipificaciones == "") {
                    Swal.close();
                    Swal({
                        title: "Error",
                        text: "Debes de seleccionar tipificaciónes.",
                        type: "error",
                    });
                    return false;
                }

                if (id_firebase != 2 && tipificacion == "") {
                    Swal.close();
                    Swal({
                        title: "Error",
                        text: "Debes de seleccionar una tipificación.",
                        type: "error",
                    });
                    return false;
                }

                services
                    .gestionarSoporteGpon(
                        id_soporte,
                        tipificacion,
                        tipificaciones,
                        observacion,
                        $rootScope.galletainfo.login
                    )
                    .then(function (data) {
                        Swal.close();
                        if (data.data.state == 99) {
                            swal({
                                type: "error",
                                title: data.data.title,
                                text: data.data.msg,
                                timer: 4000,
                            }).then(function () {
                                $cookies.remove("usuarioseguimiento");
                                $location.path("/");
                                $rootScope.galletainfo = undefined;
                                $rootScope.permiso = false;
                                $route.reload();
                            });
                        } else if (data.data.state == 1) {
                            Swal({
                                type: "success",
                                title: "Muy bien",
                                text: data.data.msg,
                                timer: 4000,
                            }).then(function () {
                                $route.reload();
                            })

                        } else if (data.data.state == 0 || data.data.state == 3) {
                            Swal({
                                type: "info",
                                title: "Ops...",
                                text: data.data.msg,
                                timer: 4000,
                            });
                        }
                    })
                    .catch((err) => {
                        Swal.close();
                        console.log("err", err);
                    });
            } else {
                Swal.close();
                Swal({
                    title: "Error",
                    text: "Debes ingresar una observación.",
                    type: "error",
                });
                return false;
            }
        };

        $scope.isHighlighted = function(engineer_id) {
            const highlightIds = ['1037070501', '1214719437', '1090421672', '1001577991', '1002256448', '1013368081', '1063646272'];
            return highlightIds.includes(engineer_id);
        };

        $scope.isHighlightedEQ = function(serial) {
            const highlightEqs = 'GZ2';
            return serial.includes(highlightEqs);
        };

        function trimCharacter(str, char) {
            const regex = new RegExp(`^[${char}]+|[${char}]+$`, 'g');
            return str.replace(regex, '');
        }

        $scope.formatText = function(text) {
            let trimmedStr = trimCharacter(text, ',');
            let textFormat = trimmedStr.replace(/,/g, '<br>');
            return $sce.trustAsHtml(textFormat);
        };

        // Nueva función para restringir la selección múltiple si se elige "Devolver a ETB"
        $scope.validarTipificacionGpon = function(data) {
          if (!data.tipificaciones || data.tipificaciones.length <= 1) {
              return;
          }

          // Buscamos la posición de 'Devolver a ETB' en la selección actual
          let indexDevuelto = data.tipificaciones.indexOf("Devolver a ETB");

          if (indexDevuelto !== -1) {
              // Si hay más de un elemento seleccionado y 'Devolver a ETB' está presente:
              // Forzamos a que la única selección válida sea 'Devolver a ETB'
              data.tipificaciones = ["Devolver a ETB"];
              
              // Notificamos a ui-select2 para que actualice visualmente los tags en la interfaz
              $timeout(function() {
                  $("#tipificaciones" + data.id_soporte).trigger("change");
              }, 0);
          }
      };
    }
})();