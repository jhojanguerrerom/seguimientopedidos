(function () {
    "use strict";
    angular.module("seguimientopedidos").controller("registrosnetworkfiltradotapCtrl", registrosnetworkfiltradotapCtrl);
    registrosnetworkfiltradotapCtrl.$inject = ["$scope", "$rootScope", "services", "$cookies", "$location", "$route"];

    function registrosnetworkfiltradotapCtrl($scope, $rootScope, services, $cookies, $location, $route) {
        $scope.listaRegistros = {};
        $scope.RegistrosNetwork = {};

        $scope.currentPage = 1;
        $scope.totalItems = 0;
        $scope.pageSize = 10;
        $scope.searchText = "";

        BuscarRegistrosNetwork();

        $scope.pageChanged = function () {
            let data = {page: $scope.currentPage, size: $scope.pageSize, data: $scope.RegistrosNetwork};
            BuscarRegistrosNetwork(data);
        };
        
        $scope.pageSizeChanged = function () {
            let data = {page: $scope.currentPage, size: $scope.pageSize, data: $scope.RegistrosNetwork};
            $scope.currentPage = 1;
            BuscarRegistrosNetwork(data);
        };

        if ($scope.RegistrosNetwork.fechaini === undefined || $scope.RegistrosNetwork.fechafin === undefined) {
            var tiempo = new Date().getTime();
            var date1 = new Date();
            var year = date1.getFullYear();
            var month =
                date1.getMonth() + 1 <= 9
                    ? "0" + (date1.getMonth() + 1)
                    : date1.getMonth() + 1;
            var day = date1.getDate() <= 9 ? "0" + date1.getDate() : date1.getDate();

            tiempo = year + "-" + month + "-" + day;

            $scope.fechaini = tiempo;
            $scope.fechafin = tiempo;
        }

        $scope.buscarRegistrosNetwork = function (data) {
            let date_1 = new Date(data.fechaini);
            let date_2 = new Date(data.fechafin);
            let diff = date_2 - date_1;

            let TotalDays = Math.ceil(diff / (1000 * 3600 * 24));
            if (TotalDays > 31) {
                swal({
                    type: "error",
                    text: "Para optimización de los reportes estos no pueden sobrepasar los 8 dias",
                });
            } else if (data.fechafin === undefined) {
                Swal({
                    type: "error",
                    title: "Oops...",
                    text: "Ingrese la fecha final a consultar",
                    timer: 4000,
                });
            } else if (data.fechaini === undefined) {
                Swal({
                    type: "error",
                    title: "Oops...",
                    text: "Ingrese la fecha inicial a consultar",
                    timer: 4000,
                });
            } else if (data.fechaini > data.fechafin) {
                Swal({
                    type: "error",
                    title: "Oops...",
                    text: "La fecha inicial no puede ser mayor que la final",
                    timer: 4000,
                });
            } else {
                data = {page: $scope.currentPage, size: $scope.pageSize, data: data};
                BuscarRegistrosNetwork(data);
            }
        };

        function BuscarRegistrosNetwork(data) {
            $scope.listaRegistros = "";
            if (data === "" || data === undefined) {
                $scope.currentPage = 1;
                $scope.totalItems = 0;
                $scope.pageSize = 10;
                $scope.searchText = "";
                data = {page: $scope.currentPage, size: $scope.pageSize};
            }
            services.myService(data, 'networkCtrl.php', 'registrosNetworkFiltradoTap').then((data) => {
                if (data.data.state === 99) {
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
                } else {
                    $scope.listaRegistros = data.data.data;
                    $scope.cantidad = data.data.length;
                    $scope.counter = data.data.counter;

                    $scope.totalItems = data.data.counter;
                    $scope.startItem = ($scope.currentPage - 1) * $scope.pageSize + 1;
                    $scope.endItem = $scope.currentPage * $scope.pageSize;
                    if ($scope.endItem > data.data.counter) {
                        $scope.endItem = data.data.counter;
                    }
                }
            }).catch((e) => {
                console.log(e)
            });
        }

        $scope.buscarhistoricoNetwork = function (param) {
            if (!param) {
                Swal({
                    type: 'error',
                    title: 'Opss...',
                    text: 'Ingrese la tarea a buscar',
                    timer: 4000
                })
                return;
            }
            let data = {
                page: $scope.currentPage,
                size: $scope.pageSize,
                pedido: param,
            };
            services.myService(data, 'networkCtrl.php', 'registrosNetworkFiltradoTap').then((data) => {
                if (data.data.state === 1) {
                    $scope.historicoDatos = data.data.data;
                    $("#HistoricoModal").modal('show')
                } else {
                    Swal({
                        type: "error",
                        title: "Oops...",
                        text: data.data.msj,
                        timer: 4000,
                    });
                }
            }).catch((e) => {
                console.log(e)
            })
        };

        $scope.csvRegistros = function () {
            $scope.csvPend = false;
            if ($scope.RegistrosNetwork.fechaini > $scope.RegistrosNetwork.fechafin) {
                swal({
                    type: 'info',
                    title: 'Opsss...',
                    text: 'La fecha inicial debe ser menor que la inicial',
                    timer: 4000
                })
            } else {
                services
                    .myService($scope.RegistrosNetwork, 'networkCtrl.php', 'csvRegistrosNetworkFiltradoTap')
                    .then((data) => {
                        if (data.data.state === 1) {
                            var wb = XLSX.utils.book_new();
                            var ws = XLSX.utils.json_to_sheet(data.data.data);
                            XLSX.utils.book_append_sheet(wb, ws, 'network');
                            XLSX.writeFile(wb, 'Infraestructura_Filtrado_Tap_' + tiempo + '.xlsx'); // Descarga el a
                        } else {
                            Swal({
                                type: 'error',
                                text: data.data.msj,
                                timer: 4000
                            })
                        }
                    })
                    .catch((response) => {
                        console.log(response);
                    })

            }
        };

        $scope.CopyPortaPapeles = function (data) {
            var copyTextTV = document.createElement("input");
            copyTextTV.value = data;
            document.body.appendChild(copyTextTV);
            copyTextTV.select();
            document.execCommand("copy");
            document.body.removeChild(copyTextTV);
            Swal({
                type: "info",
                title: "Aviso",
                text: "El texto seleccionado fue copiado",
                timer: 2000,
            });
        };
    }
})();