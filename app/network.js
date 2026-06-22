(function () {
    "use strict";
    angular.module("seguimientopedidos").controller("NetworkCtrl", NetworkCtrl);
    NetworkCtrl.$inject = ["$scope", "$rootScope", "services", "$route", "$sce", "$cookies", "$location", "$uibModal", "$log", "$interval", "$timeout"];

    function NetworkCtrl($scope, $rootScope, services, $route, $sce, $cookies, $location, $uibModal, $log, $interval, $timeout) {

        var tiempo = new Date().getTime();
        var date1 = new Date();
        var year = date1.getFullYear();
        var month = date1.getMonth() + 1 <= 9 ? "0" + (date1.getMonth() + 1) : date1.getMonth() + 1;
        var day = date1.getDate() <= 9 ? "0" + date1.getDate() : date1.getDate();

        tiempo = year + "-" + month + "-" + day;
        $scope.Geco = {};
        $scope.activeTabIndex = 1;
        init();

        $scope.loadingAdvance = false;
        $scope.loadingNewAdvance = false;

        function init() {
            cierreSNR();
            despacho();
            soporteTecnico();
        }

        /* SNR */
        function cierreSNR() {
            let datos = {
                'buscar': {
                    clasificador: 'snr',
                    regiones: '', tecnologia: '', tipo_orden: '', tipo_evento: ''
                },
            }
            services.myService(datos, 'networkCtrl.php', 'filterDataByClasificador').then((data) => {
                $scope.dataSnr = data.data.data;
                $scope.countSnr = data.data.counter;
            }).catch((e) => {
                console.log(e)
            })
        }
        
        /* DESPACHO */
        function despacho() {
            let datos = {
                'buscar': {
                    clasificador: 'dispatch',
                    regiones: '', tecnologia: '', tipo_orden: '', tipo_evento: ''
                },
            }

            services.myService(datos, 'networkCtrl.php', 'filterDataByClasificador').then((data) => {
                $scope.dataDispatch = data.data.data;
                $scope.countDispatch = data.data.counter;
            }).catch((e) => {
                console.log(e)
            });
        }
        /* FIN DESPACHO */

        /* SOPORTE TECNICO */
        function soporteTecnico() {
            let datos = {
                'buscar': {
                    clasificador: 'support',
                    regiones: '', tecnologia: '', tipo_orden: '', tipo_evento: ''
                },
            }

            services.myService(datos, 'networkCtrl.php', 'filterDataByClasificador').then((data) => {
                $scope.dataSupport = data.data.data;
                $scope.countSupport = data.data.counter;
            }).catch((e) => {
                console.log(e)
            });
        }
        /* FIN SOPORTE TECNICO */

        $scope.pageChanged = function () {
            let data = {'buscar': $scope.mn}
            //registros(data);
            $scope.registrosMnTiempo(data);
        }

        $scope.pageSizeChanged = function () {
            let data = $scope.mn
            //registros(data);
            $scope.registrosMnTiempo(data);
        }

        $scope.marcarEngestion = (data, n, networkData) => {
            let datos = {'tarea': data, 'usuario': $rootScope.login, 'id': data.id}
            services.myService(datos, 'networkCtrl.php', 'marca').then((data) => {
                if (data.data.state === 99) {
                    swal({
                        type: "error", title: data.data.title, text: data.data.msg, timer: 4000,
                    }).then(function () {
                        $cookies.remove("usuarioseguimiento");
                        $location.path("/");
                        $rootScope.galletainfo = undefined;
                        $rootScope.permiso = false;
                        $route.reload();
                    });
                } else if (data.data.state) {
                    Swal({
                        type: 'success', title: 'Muy Bien', text: data.data.msj, timer: 4000
                    }).then(() => {
                        switch (n) {
                            case 1:
                                $scope.filterDataByMasivoIndividual(networkData)
                                break;
                            case 2:
                                $scope.filterDataBySNR(networkData)
                                break;
                            case 3:
                                $scope.avancesHoraSolucion({regiones: '', tecnologia: ''});
                                break;
                            case 5:
                                $scope.filterDataByDespacho(networkData)
                                break;
                            case 9:
                                $scope.filterDataBySoporteTecnico(networkData)
                                break;
                            default:
                                break;
                        }
                    });
                } else {
                    Swal({
                        type: 'error', title: 'Opps..', text: data.data.msj, timer: 4000
                    })
                }
            }).catch((e) => {
                console.log(e)
            })
        }

        $scope.GuardarMavisoIndividual = (data, n, networkData) => {

            data.tipificaciones = data.tipo_accion
            data.tipificaciones2 = data.tipificacion

            if (data.estado === '0') {
                Swal({
                    type: 'error', title: 'Opps..', text: 'Debes marcar la tarea', timer: 4000
                })
                return;
            }

            if (!data.tipificaciones) {
                Swal({
                    type: 'error', title: 'Opps..', text: 'Debes seleccionar tipificacion', timer: 4000
                })
                return;
            }

            if (!data.tipificaciones2) {
                Swal({
                    type: 'error', title: 'Opps..', text: 'Debes seleccionar tipificacion 2', timer: 4000
                })
                return;
            }
            let datos = {
                'tipificacion': data.tipificaciones,
                'tipificaciones2': data.tipificaciones2,
                'usuario': data.login_gestion,
                'id': data.id,
                'usuario_gestion': $rootScope.login
            }
            let mesa = data.mesa;

            swal({
                title: "Observaciones",
                input: "textarea",
                showCancelButton: true,
                cancelButtonText: 'Cancel',
                confirmButtonText: "Guardar ",
                inputValidator: function (value) {
                    return new Promise(function (resolve, reject) {
                        if (value != '' && value != null) {
                            datos.observacion = value;
                            services.myService(datos, 'networkCtrl.php', 'guarda').then((data) => {
                                if (data.data.state) {
                                    Swal({
                                        type: 'success', title: 'Bien', text: data.data.msj, timer: 4000
                                    }).then(() => {
                                        switch (n) {
                                            case 1:
                                                $scope.filterDataByMasivoIndividual(networkData)
                                                break;
                                            case 2:
                                                $scope.filterDataBySNR(networkData)
                                                break;
                                            case 3:
                                                $scope.avancesHoraSolucion({regiones: '', tecnologia: ''});
                                                break;
                                            case 5:
                                                $scope.filterDataByDespacho(networkData)
                                                break;
                                            case 9:
                                                $scope.filterDataBySoporteTecnico(networkData)
                                                break;
                                            default:
                                                break;
                                        }
                                    })
                                } else {
                                    Swal({
                                        type: 'error', title: 'Opps..', text: data.data.msj, timer: 4000
                                    })
                                }
                            }).catch((e) => {
                                console.log(e)
                            })
                        } else {
                            Swal({
                                type: 'error', title: 'Opps..', text: 'Debes ingresar observaciones', timer: 4000
                            })
                        }
                    });
                }
            })
        }

        $scope.GuardarPermisoAcceso = (data, n, networkData) => {

            if (data.estado === '0') {
                Swal({
                    type: 'error', title: 'Opps..', text: 'Debes marcar la tarea', timer: 4000
                })
                return;
            }

            if (!data.tipificaciones2) {
                Swal({
                    type: 'error', title: 'Opps..', text: 'Debes seleccionar tipificacion', timer: 4000
                })
                return;
            }
            let datos = {
                'tipificaciones2': data.tipificaciones2,
                'usuario': data.login_gestion,
                'id': data.id,
                'usuario_gestion': $rootScope.login
            }
            let mesa = data.mesa;

            swal({
                title: "Observaciones",
                input: "textarea",
                showCancelButton: true,
                cancelButtonText: 'Cancel',
                confirmButtonText: "Guardar ",
                inputValidator: function (value) {
                    return new Promise(function (resolve, reject) {
                        if (value != '' && value != null) {
                            datos.observacion = value;
                            services.myService(datos, 'networkCtrl.php', 'guardaPermisoAcceso').then((data) => {
                                if (data.data.state) {
                                    Swal({
                                        type: 'success', title: 'Bien', text: data.data.msj, timer: 4000
                                    }).then(() => {
                                        switch (n) {
                                            case 5:
                                                $scope.filterDataByDespacho(networkData);
                                                break;
                                            case 9:
                                                $scope.filterDataBySoporteTecnico(networkData);
                                                break;
                                            default:
                                                break;
                                        }
                                    })
                                } else {
                                    Swal({
                                        type: 'error', title: 'Opps..', text: data.data.msj, timer: 4000
                                    })
                                }
                            }).catch((e) => {
                                console.log(e)
                            })
                        } else {
                            Swal({
                                type: 'error', title: 'Opps..', text: 'Debes ingresar observaciones', timer: 4000
                            })
                        }
                    });
                }
            })
        }

        $scope.modalObservacion = (data) => {

            $scope.modalTicketStr = data['numero_ticket'];
            $scope.modalObservacionStr = data['observacion_tecnico'];
            $('#observacionModal').modal('show');

        }

        $scope.updateTipificaciones2 = function(data) {
            if (data.tipo_accion === 'Aceptado para cierre') {
                data.tipificacion = 'Servicio operativo';
            } else if (data.tipo_accion === 'En monitoreo') {
                data.tipificacion = 'En monitoreo';
            } else if (data.tipo_accion === 'Rechazado al técnico') {
                data.tipificacion = '';
            }
        };

        $scope.GestionAvance = (data, n) => {

            if (data.estado === '0') {
                Swal({
                    type: 'error', title: 'Opps..', text: 'Debes marcar la tarea', timer: 4000
                })
                return;
            }

            if (data.login_gestion !== $rootScope.login) {
                Swal({
                    type: 'error', title: 'Opps..', text: 'Esta siendo atentidida por otro asesor', timer: 4000
                })
                return;
            }

            $scope.dataGestion = data;

            services.myService(data, 'networkCtrl.php', 'detalleAvancesHoraSolucion').then((data) => {
                $scope.avances = data.data.data;

                console.log("$scope.avances", $scope.avances);
                $('#gestionarAvance').modal('show');
            }).catch((e) => {
                console.log(e)
            });
        }

        $scope.GuardarGestionAvance = async (data) => {
            
            $scope.loadingAdvance = true;

            if (data[0]['avanceData']['estado_avance'] == '') {
                Swal({
                    type: 'error', title: 'Opps..', text: 'Debe de seleccionar un estado.'
                });
                return;
            }

            let datos = {
                id: data[0]['id'],
                avance: data[0]['avanceData']['avance'], 
                estado_avance: (data[0]['avanceData']['estado_avance'] == '') ? '0' : data[0]['avanceData']['estado_avance'],
                login_gestion: $rootScope.login,
            };


            services.myService(datos, 'networkCtrl.php', 'guardarGestionAvance').then(async (data) => {

                console.log("Response guardarGestionAvance",data);

                if (data.data.state) {
                    Swal({
                        type: 'success', title: 'Bien', text: data.data.msj
                    }).then(() => {
                        $scope.avancesHoraSolucion({regiones: '', tecnologia: ''});
                        $('#gestionarAvance').modal('hide');
                    })
                } else {
                    Swal({
                        type: 'error', title: 'Opps..', text: data.data.msj
                    })
                }

                $scope.loadingAdvance = false;
            }).catch((e) => {
                console.log(e)
            });

        }

        $scope.avancesHoraSolucion = (data = {regiones: '', tecnologia: ''}) => {

            const {
                regiones,
                tecnologia,
            } = data;

            let datos = {
                'buscar': {
                    regiones: (regiones == '' || regiones == undefined) ? "" : (regiones.length > 1) ? regiones.join(",") : regiones[0],
                    tecnologia: (tecnologia == '' || tecnologia == undefined) ? "" : (tecnologia.length > 1) ? tecnologia.join(",") : tecnologia[0],
                },
            }

            services.myService(datos, 'networkCtrl.php', 'avancesHoraSolucion').then((data) => {
                $scope.registros = data.data.data;
                $scope.Items5 = data.data.counter;
            }).catch((e) => {
                console.log(e)
            })
        }

        $scope.filterDataByMasivoIndividual = (data = {clasificador: 'cierre_masivo,cierre_individual', regiones: '', tecnologia: '', tipo_orden: '', tipo_solicitud: '', tipo_evento: ''}) => {
            
            const {
                regiones,
                tecnologia,
                tipo_orden,
                tipo_evento
            } = data;

            let datos = {
                'buscar': {
                    clasificador: 'cierre_masivo,cierre_individual',
                    regiones: (regiones == '' || regiones == undefined) ? "" : (regiones.length > 1) ? regiones.join(",") : regiones[0],
                    tecnologia: (tecnologia == '' || tecnologia == undefined) ? "" : (tecnologia.length > 1) ? tecnologia.join(",") : tecnologia[0],
                    tipo_orden: (tipo_orden == '' || tipo_orden == undefined) ? "" : (tipo_orden.length > 1) ? tipo_orden.join(",") : tipo_orden[0],
                    tipo_evento: (tipo_evento == '' || tipo_evento == undefined) ? "" : (tipo_evento.length > 1) ? tipo_evento.join(",") : tipo_evento[0],
                },
            }

            services.myService(datos, 'networkCtrl.php', 'filterDataByClasificador').then((data) => {
                $scope.mesa1 = data.data.data;
                $scope.Items1 = data.data.counter;
            }).catch((e) => {
                console.log(e)
            });
        }

        $scope.filterDataBySNR = (data = {clasificador: 'cierre_masivo,cierre_individual,avance_solucion_falla', regiones: '', tecnologia: '', tipo_orden: '', tipo_solicitud: '', tipo_evento: ''}) => {
            
            const {
                regiones,
                tipo_evento,
                tecnologia
            } = data;
            
            let datos = {
                'buscar': {
                    clasificador: 'snr',
                    tecnologia: (tecnologia == '' || tecnologia == undefined) ? "" : (tecnologia.length > 1) ? tecnologia.join(",") : tecnologia[0],
                    regiones: (regiones == '' || regiones == undefined) ? "" : (regiones.length > 1) ? regiones.join(",") : regiones[0],
                    tipo_orden: '',
                    tipo_evento: (tipo_evento == '' || tipo_evento == undefined) ? "" : (tipo_evento.length > 1) ? tipo_evento.join(",") : tipo_evento[0],
                },
            }

            services.myService(datos, 'networkCtrl.php', 'filterDataByClasificador').then((data) => {
                $scope.dataSnr = data.data.data;
                $scope.countSnr = data.data.counter;
            }).catch((e) => {
                console.log(e)
            });
        }

        $scope.filterDataByDespacho = (data = {clasificador: '', regiones: '', tecnologia: '', tipo_orden: '', tipo_solicitud: '', tipo_evento: ''}) => {

            const {
                clasificador,
                regiones,
                tecnologia,
                tipo_orden,
                tipo_solicitud,
                tipo_evento
            } = data;

            let datos = {
                'buscar': {
                    clasificador: (clasificador == '' || clasificador == undefined) ? "dispatch" : (clasificador.length > 1) ? clasificador.join(",") : clasificador[0],
                    //tipo_solicitud: (tipo_solicitud == '' || tipo_solicitud == undefined) ? "Permiso ingreso,Solicitud apertura tapa,Hold detenido,Reasignar orden" : (tipo_solicitud.length > 1) ? tipo_solicitud.join(",") : tipo_solicitud[0],
                    regiones: (regiones == '' || regiones == undefined) ? "" : (regiones.length > 1) ? regiones.join(",") : regiones[0],
                    tecnologia: (tecnologia == '' || tecnologia == undefined) ? "" : (tecnologia.length > 1) ? tecnologia.join(",") : tecnologia[0],
                    tipo_orden: (tipo_orden == '' || tipo_orden == undefined) ? "" : (tipo_orden.length > 1) ? tipo_orden.join(",") : tipo_orden[0],
                    tipo_evento: (tipo_evento == '' || tipo_evento == undefined) ? "" : (tipo_evento.length > 1) ? tipo_evento.join(",") : tipo_evento[0],
                },
            }

            services.myService(datos, 'networkCtrl.php', 'filterDataByClasificador').then((data) => {
                $scope.dataDispatch = data.data.data;
                $scope.countDispatch = data.data.counter;
            }).catch((e) => {
                console.log(e)
            });
        }

        $scope.filterDataBySoporteTecnico = (data = {clasificador: 'soporte', regiones: '', tecnologia: '', tipo_orden: '', tipo_solicitud: '', tipo_evento: ''}) => {

            const {
                regiones,
                tecnologia,
                tipo_orden,
                tipo_solicitud,
                tipo_evento
            } = data;

            let datos = {
                'buscar': {
                    clasificador: 'support',
                    //tipo_solicitud: (tipo_solicitud == '' || tipo_solicitud == undefined) ? "Orden sin esquemas,Esquemas extremos clientes" : (tipo_solicitud.length > 1) ? tipo_solicitud.join(",") : tipo_solicitud[0],
                    regiones: (regiones == '' || regiones == undefined) ? "" : (regiones.length > 1) ? regiones.join(",") : regiones[0],
                    tecnologia: (tecnologia == '' || tecnologia == undefined) ? "" : (tecnologia.length > 1) ? tecnologia.join(",") : tecnologia[0],
                    tipo_orden: (tipo_orden == '' || tipo_orden == undefined) ? "" : (tipo_orden.length > 1) ? tipo_orden.join(",") : tipo_orden[0],
                    tipo_evento: (tipo_evento == '' || tipo_evento == undefined) ? "" : (tipo_evento.length > 1) ? tipo_evento.join(",") : tipo_evento[0],
                },
            }

            services.myService(datos, 'networkCtrl.php', 'filterDataByClasificador').then((data) => {
                $scope.dataSupport = data.data.data;
                $scope.countSupport = data.data.counter;
            }).catch((e) => {
                console.log(e)
            });
        }

        $scope.CopyPortaPapeles = (data) => {
            var copyTextTV = document.createElement("input");
            copyTextTV.value = data;
            document.body.appendChild(copyTextTV);
            copyTextTV.select();
            document.execCommand("copy");
            document.body.removeChild(copyTextTV);
            Swal({
                type: 'info', title: 'Aviso', text: "El texto seleccionado fue copiado", timer: 2000
            });
        }

        $scope.recargaPageGestion = (n, networkData) => {
            switch (n) {
                case 3:
                    $scope.avancesHoraSolucion({regiones: '', tecnologia: ''});
                    break;
                case 4:
                    filtradoTap();
                    break;
                default:
                    break;
            }
        }

        $scope.nuevoModalAvance = () => {
            $scope.newAvanceData = {
                numero_ticket: '',
                region: '',
                tecnologia: '',
                avance: '',
                hora_solucion: ''
            };
            $('#nuevoModalAvance').modal("show");
        }

        $scope.nuevoAvance = (data) => {

            $scope.loadingNewAdvance = true;

            if (
                data.avance === '' ||
                data.numero_ticket === '' ||
                data.region === '' ||
                data.tecnologia === ''
            ) {
                Swal({
                    type: 'error', title: 'Opps..', text: 'Debes de diligenciar todos los campos', timer: 4000
                })
                return;
            }

            let datos = {
                hora_solucion: "",
                avance: data.avance,
                numero_ticket: data.numero_ticket,
                region: data.region,
                tecnologia: data.tecnologia,
                login_asesor: $rootScope.login,
            }

            services.myService(datos, 'networkCtrl.php', 'nuevoAvance').then(async (data) => {

                if (data.data.state) {
                    $scope.avancesHoraSolucion({regiones: '', tecnologia: ''});
                    Swal({
                        type: 'success', title: 'Muy Bien', text: data.data.msj
                    }).then(() => {
                        $('#nuevoModalAvance').modal('hide');
                    });
                } else {
                    Swal({
                        type: 'error', title: 'Opps..', text: data.data.msj
                    });
                }

                $scope.loadingNewAdvance = false;
            }).catch((e) => {
                console.log(e)
            });

            console.log(datos);

        }


    }
})();
