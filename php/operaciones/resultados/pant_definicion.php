<?php
class pant_definicion extends toba_ei_pantalla
{
	function generar_layout()
	{
		echo '<div>';		
			$this->dep('form_definicion')->generar_html();
			$this->dep('cuadro_dinamico')->generar_html();
		echo '</div>';

		$type = $this->controlador()->get_tipo_grafico();

		if (!$type) {
			return;
		}

		$datos = $this->controlador()->get_datos_grafico();
		
		if (!$datos) {
			return;
		}
		
		$id_chart = 0;

        echo '
            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
            <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>
        ';

		foreach ($datos as $pregunta) :
			$id_chart++;

			echo '
			<br>
			<div class="container">
				<h3>'. 
					$pregunta['encuesta_nombre'] . ' - ' . $pregunta['concepto_nombre'] . ' - ' . $pregunta['elemento_nombre'] . ' - ' . $pregunta['bloque_nombre'] . ' - ' . $pregunta['pregunta_nombre'] .
				'</h3>
				<br>
				<div style="width: 50%" class="container">
					<canvas id="'.$id_chart.'" height="450" width="600"></canvas>
				</div>
			</div>
			';

			$labels = explode('|', $pregunta['respuesta_valor']);
			$respuestas = explode('|', $pregunta['cantidad_elegidas']);
			
            if ($type == 'radar') {
                $script_scale_r = "
                    r: {
                        angleLines: {
                            display: true,
                        },
                        suggestedMin: 0
                    },
                ";
            } else {
                $script_scale_r = "";
            }

            if ($type == 'doughnut' || $type == 'pie') {
                $script_plugin = "plugins: [ChartDataLabels]";
                $script_percentaje = "
                    plugins: {
                        datalabels: {
                        formatter: (value, ctx) => {
                            const total = ctx.chart.data.datasets[0].data.reduce((a, b) => parseFloat(a) + parseFloat(b), parseFloat(0));
                            const percentage = ((value / total) * parseFloat(100)).toFixed(2) + '%';
                            return percentage;
                        },
                        color: '#000000',
                        font: {
                            size: 14,
                            },
                        },
                    }
                ";
            } else {
                $script_plugin = "";
                $script_percentaje = "";
            }

			$script_grafico = "
            <script>
				const ctx".$id_chart." = document.getElementById('".$id_chart."');

				new Chart(ctx".$id_chart.", {
				    type: '".$type."',
				    data: {
				      	labels: [";
						foreach ($labels as $label) {
							$script_grafico .= "'".$label."',";
						}

					$script_grafico .= "],
				    datasets: [{
				        label: 'Cantidad de respuestas',
				        data: [";
						foreach ($respuestas as $respuesta) {
							$script_grafico .= "'".$respuesta."',";
						}

					$script_grafico .= "],
				        borderWidth: 1
				      }]
				    },
				    options: {
				      	scales: {
                            $script_scale_r
					        y: {
					          	beginAtZero: true
					       	}
					    },
                        $script_percentaje
				    },
                    $script_plugin
				});

			</script>
	            ";

	        echo $script_grafico;
		endforeach;
	}
}

?>