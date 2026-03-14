<?php

class Symbol {

    protected $_value;

}

class Particle {

    protected $_symbol;

}

$frequency = array(
    'a' => '0.08167',
    'b' => '0.01492',
    'c' => '0.02782',
    'd' => '0.04253',
    'e' => '0.12702',
    'f' => '0.02228',
    'g' => '0.02015',
    'h' => '0.06094',
    'i' => '0.06966',
    'j' => '0.00153',
    'k' => '0.00772',
    'l' => '0.04025',
    'm' => '0.02406',
    'n' => '0.06749',
    'o' => '0.07507',
    'p' => '0.01929',
    'q' => '0.00095',
    'r' => '0.05987',
    's' => '0.06327',
    't' => '0.09056',
    'u' => '0.02758',
    'v' => '0.00978',
    'w' => '0.0236',
    'x' => '0.0015',
    'y' => '0.01974',
    'z' => '0.00074',
);

$counts = array(
    'a' => 0,
    'b' => 0,
    'c' => 0,
    'd' => 0,
    'e' => 0,
    'f' => 0,
    'g' => 0,
    'h' => 0,
    'i' => 0,
    'j' => 0,
    'k' => 0,
    'l' => 0,
    'm' => 0,
    'n' => 0,
    'o' => 0,
    'p' => 0,
    'q' => 0,
    'r' => 0,
    's' => 0,
    't' => 0,
    'u' => 0,
    'v' => 0,
    'w' => 0,
    'x' => 0,
    'y' => 0,
    'z' => 0,
);

$reverseEng = isset($_POST['reverseEng']) ? $_POST['reverseEng'] : false;
$secret = isset($_POST['secret']) ? $_POST['secret'] : 'Esp qtcde nzyqpcpynp zy esp ezatn zq Lcetqtntlw Tyepwwtrpynp hld spwo le Olcexzfes Nzwwprp ty estd jplc.';
$k = isset($_POST['k']) ? (int) $_POST['k'] : 1;
$particlesPerLetter = isset($_POST['particles']) ? (int) $_POST['particles'] : 3;
$noiseRatio = isset($_POST['noiseRatio']) && $_POST['noiseRatio'] < 1 ? (float) $_POST['noiseRatio'] : 0.5;
$useSqrt = isset($_POST['useSqrt']) && $_POST['useSqrt'] == 0 ? 0 : 1;
$smoothOriginal = isset($_POST['smoothOriginal']) ? true : false;
$frequencyChange = false;
$untilConvergence = false;

for ($i = 0; $i < strlen($secret); $i++) {
    $letter = strtolower($secret[$i]);

    if (!isset($counts[$letter])) {
        continue;
    }

    $counts[$letter]++;
}

$countsTotal = array_sum($counts);
$countsFrequency = array();
$n = count($frequency);

$countsFrequencyTotal = 0;

foreach ($counts as $letter => $count) {
    $cFrequency = round(($count + $k) / ($countsTotal + ($k * $n)), 5);
    $countsFrequency[$letter] = $cFrequency;
    $countsFrequencyTotal += $cFrequency;
}

if ($smoothOriginal) {
    foreach ($frequency as $Oletter => &$lOFrequency) {
        $lOFrequency = round(($lOFrequency + ($k / 4 * (1 / count($frequency)))) / (array_sum($frequency) + ($k / 4)), 5);
    }
}

$weighted = array();

foreach ($frequency as $A0letter => $A0letterFrequency) {
    for ($particleI = 0; $particleI < $particlesPerLetter; $particleI++) {
        $weighted[] = array('letter' => $A0letter, 'weight' => 0);
    }
}

$scatterColumns = array();

$scatterColumn = array();
foreach ($countsFrequency as $letter => $xFreq) {
    $scatterColumn[$letter] = 1;
}

$scatterColumns[] = $scatterColumn;
$weightLog = array();
$weightLogNormalized = array();
$stopCycle = false;

$lIndex = 0;

foreach ($countsFrequency as $letter => $letterFrequency) {
    // 1) Weight particles by distance of current frequency vs particle letter frequency
    $normalizer = 0;

    $weightHistory = $frequency;
    $weightHistoryNormalized = $frequency;
    
    foreach ($weightHistory as $wI => &$wV) {
        $weightHistory[$wI] = 0;
        $weightHistoryNormalized[$wI] = 0;
    }

    for ($i = 0; $i < count($weighted); $i++) {
        $lFrequency = $frequency[$weighted[$i]['letter']];
        $error = $lFrequency - $letterFrequency;
        if ($useSqrt == 1) {
            $distance = 1 / sqrt(abs($error));
        } else {
            $distance = 1 / abs($error);
        }
        $weighted[$i]['weight'] = $distance;
        $normalizer += $distance;

        if ($weightHistory[$weighted[$i]['letter']] == 0) {
            $weightHistory[$weighted[$i]['letter']] = $distance;
        }
    }
    // 2) Normalize weights
    for ($i = 0; $i < count($weighted); $i++) {
        $weight = $weighted[$i]['weight'];
        $normalizedWeight = $weight / $normalizer;
        $weighted[$i]['weight'] = $normalizedWeight;
        
        $weightHistoryNormalized[$weighted[$i]['letter']] += $normalizedWeight;
    }

    // 3) Sample new particles

    $oldWeighted = $weighted;
    $weighted = array();

    for ($i = 0; $i < $particlesPerLetter * $n; $i++) {
        $weightSum = 0;
        $index = rand(0, 10000) / 10000;
        for ($j = 0; $j < count($oldWeighted); $j++) {
            $treshold = ($oldWeighted[$j]['weight'] + $weightSum);

            if ($index < $treshold) {
                $weighted[] = array('letter' => $oldWeighted[$j]['letter'], 'weight' => 0);
                break;
            }

            $weightSum += $oldWeighted[$j]['weight'];
        }
    }

    $lTarget = true;
    foreach ($weighted as $lParticle => $lItem) {
        if ($lTarget === true) {
            $lTarget = $lItem['letter'];
        } else if ($lItem['letter'] != $lTarget) {
            $lTarget = false;
        }
    }

    // 3) Rotate particle array
    for ($i = 0; $i < count($weighted); $i++) {
        $letterX = $weighted[$i]['letter'];
        $letterNew = false;
        $stop = false;
        foreach ($frequency as $fLetter => $letterFrequencyX) {
            if ($stop == true) {
                $noise = rand(0, 100);
                if ($noise >= $noiseRatio) {
                    $letterNew = $fLetter;
                } else {
                    $letterNew = $letterX;
                }
                break;
            }

            if ($fLetter == $letterX) {
                $stop = true;
            }
        }

        if ($letterNew == false) {
            $letterNew = 'a';
        }
        $weighted[$i]['letter'] = $letterNew;
    }

    $particleFilterStatus = array();
    foreach ($frequency as $key => $value) {
        $particleFilterStatus[$key] = 0;
    }


    foreach ($weighted as $item) {
        $particleFilterStatus[$item['letter']]++;
    }
    //echo $xx . PHP_EOL;

    $scatterColumn = array();

    foreach ($particleFilterStatus as $key => $value) {
        $scatterColumn[$key] = $value;
    }

    $scatterColumns[] = $scatterColumn;

    $weightLog[] = $weightHistory;
    $weightLogNormalized[] = $weightHistoryNormalized;

    if ($lTarget !== false) {
        //var_dump($weighted);
        break;
}

    if (!$untilConvergence && $letter == 'z') {
        $stopCycle = true;
    }

    $lIndex++;
}

$letters = array();
foreach ($weighted as $particle) {
    if (!isset($letters[$particle['letter']])) {
        $letters[$particle['letter']] = 0;
    }

    $letters[$particle['letter']]++;
}

arsort($letters);

$encodedLetter = $letter;
$decodedLetter = key($letters);

$alphabet = array_keys($frequency);
$encodedLetterIndex = array_search($encodedLetter, $alphabet);
$decodedLetterIndex = array_search($decodedLetter, $alphabet);
$indexDiff = abs($encodedLetterIndex - $decodedLetterIndex);

$translation = array();

foreach ($alphabet as $i => $letter) {
    $translationIndex = ($i + $indexDiff + 1) % count($alphabet);
    $translation[] = $alphabet[$translationIndex];
}

$translationMap = array_combine($translation, $alphabet);

$decodedMessage = '';

for ($i = 0; $i < strlen($secret); $i++) {
    $letter = strtolower($secret[$i]);

    if (isset($translationMap[$letter])) {
        $decodedMessage .= $translationMap[$letter];
    } else {
        $decodedMessage .= $letter;
    }
}


$maxLFrequency = 0;

foreach ($countsFrequency as $aLetter => $lFrequency) {
    if ($lFrequency > $maxLFrequency) {
        $maxLFrequency = $lFrequency;
    }
}

foreach ($frequency as $aLetter => $lFrequency) {
    if ($lFrequency > $maxLFrequency) {
        $maxLFrequency = $lFrequency;
    }
}

$maxLFrequency = round($maxLFrequency, 2);
?>


<html>
    <head>
        <script type="text/javascript" src="https://www.google.com/jsapi"></script>
        <script type="text/javascript">
            google.load("visualization", "1", {packages:["corechart", 'motionchart']});
            google.setOnLoadCallback(drawChart);
            function drawChart() {
                var data = new google.visualization.DataTable();
                data.addRows(<?php echo ((count(current($weightLogNormalized)) + count(current($weightLog)) + count($scatterColumns[0]) + count($frequency)) * (count($scatterColumns))) ?>);
                data.addColumn('string', 'Letter');
                data.addColumn('number', 'Measurement index')
                data.addColumn('number', 'Letter index');
                data.addColumn('number', 'Count | Norm. sum | Non-norm. per part. | Measurement | Alphabet');
                data.addColumn('number', 'Particle Count');
<?php
$i = 0;
$shift = 0;
foreach ($scatterColumns as $measurementIndex => $column) {
    $columnValues = array_values($column);
    $indexes = array_values($countsFrequency);

    if (!isset($indexes[$measurementIndex])) {
        break;
    }


    foreach ($frequency as $letter => $letterFrequency) {
        $letterIndex = array_search($letter, array_keys($frequency));
                echo "
                          data.setValue(" . $i . ", 0, 'frequency-" . $letterIndex . "');
                          data.setValue(" . $i . ", 1, " . $measurementIndex . ");
                          data.setValue(" . $i . ", 2, " . $letterIndex . ");
                          data.setValue(" . $i . ", 3, 0.8);
                          data.setValue(" . $i . ", 4, " . (500 * $letterFrequency) . ");";
                $i++;        
    }
    
    if (isset($weightLog[$measurementIndex])) {
        $weightValues = array_values($weightLog[$measurementIndex]);

        foreach ($indexes as $mIndex => $mValue) {
            if ($weightValues[$mIndex] != 0) {
                $weightValue = $weightValues[$mIndex];
                $shiftIndex = ($mIndex - $shift) + count($scatterColumns[0]);
                echo "
                          data.setValue(" . $i . ", 0, 'history-" . $shiftIndex . "');
                          data.setValue(" . $i . ", 1, " . $measurementIndex . ");
                          data.setValue(" . $i . ", 2, " . $mIndex . ");
                          data.setValue(" . $i . ", 3, 0.4);
                          data.setValue(" . $i . ", 4, " . 50 * ($weightValue / max($weightValues)) . ");";
                $i++;
            }
        }
    }

    if (isset($weightLogNormalized[$measurementIndex])) {
        $weightValues = array_values($weightLogNormalized[$measurementIndex]);

        foreach ($indexes as $mIndex => $mValue) {
            if ($weightValues[$mIndex] != 0) {
                $weightValue = $weightValues[$mIndex];
                $shiftIndex = ($mIndex - $shift) + count($scatterColumns[0]);
                echo "
                          data.setValue(" . $i . ", 0, 'historyNormalized-" . $shiftIndex . "');
                          data.setValue(" . $i . ", 1, " . $measurementIndex . ");
                          data.setValue(" . $i . ", 2, " . $mIndex . ");
                          data.setValue(" . $i . ", 3, 0.2);
                          data.setValue(" . $i . ", 4, " . (50 * $weightValue) . ");";
                $i++;
            }
        }
    }

    foreach ($columnValues as $letterIndex => $measurement) {
        if ($measurement != 0) {
        $shiftIndex = ($letterIndex - $shift) + count($scatterColumns[0]);
        echo "
                          data.setValue(" . $i . ", 0, '" . $shiftIndex . "');
                          data.setValue(" . $i . ", 1, " . $measurementIndex . ");
                          data.setValue(" . $i . ", 2, " . $letterIndex . ");
                          data.setValue(" . $i . ", 3, 0);
                          data.setValue(" . $i . ", 4, " . $measurement . ");";
        $i++;
        }
    }

    if (isset($indexes[$measurementIndex])) {
        echo "data.addRow(['measurement', " . ($measurementIndex) . ", " . $measurementIndex . ", 0.6, " . (float) 500 * $indexes[$measurementIndex] . "]);";
    }
    $shift++;
}
?>

        var options = {
            width: 1200, height: 500, title: 'Possible translations',
            state: '{"xZoomedDataMin":0,"dimensions":{"iconDimensions":["dim0"]},"yZoomedDataMin":0,"time":"1900","yLambda":1,"yAxisOption":"3","xZoomedIn":false,"showTrails":true,"orderedByY":false,"yZoomedIn":false,"xZoomedDataMax":25,"iconKeySettings":[],"uniColorForNonSelected":false,"xLambda":1,"colorOption":"4","playDuration":15000,"xAxisOption":"2","sizeOption":"4","orderedByX":false,"nonSelectedAlpha":0.4,"duration":{"timeUnit":"Y","multiplier":1},"yZoomedDataMax":0,"iconType":"BUBBLE"}'
        };

        var chart = new google.visualization.MotionChart(document.getElementById('motion_div'));
        chart.draw(data, options);

        var data = new google.visualization.DataTable();
        data.addColumn('number', 'Letter index');
<?php
foreach ($scatterColumns as $i => $column) {
    echo "data.addColumn('number', 'Measurement " . ($i + 1) . "');";
}

foreach ($scatterColumns[0] as $letter => $measurement) {
    $values = array();
    $i = 1;
    foreach ($scatterColumns as $index => $scColumn) {
        if ($scColumn[$letter] > 0) {
            $values[] = $i;
        } else {
            $values[] = 0;
        }
        $i++;
    }
    echo "data.addRow([" . (int) array_search($letter, array_keys($frequency)) . ", " . implode(",", $values) . "]);";
}
?>

        var options = {
            width: 900, height: 500, title: 'Possible translations',
            vAxis: {minValue: 1, maxValue: <?php echo count($scatterColumns); ?>, viewWindow: {min:1}, viewWindowMode: 'explicit', title: 'Measurement number',  titleTextStyle: {color: 'red'}, gridlines: {color: '#333', count: <?php echo count($scatterColumns); ?>}},
            hAxis: {title: 'Letter index',  titleTextStyle: {color: 'red'}}

        };

        var chart = new google.visualization.ScatterChart(document.getElementById('chart_div'));
        chart.draw(data, options);

        var data = new google.visualization.DataTable();
        data.addColumn('string', 'Letter');
        data.addColumn('number', 'Frequency');
<?php
foreach ($frequency as $letter => $lFrequency) {
    echo "data.addRow(['" . $letter . "', " . $lFrequency . "]);";
}
?>

        var options = {
            width: 800, height: 240,
            title: 'English alphabet letter frequency',
            vAxis: {title: 'Letter',  titleTextStyle: {color: 'red'}, maxValue: <?php echo $maxLFrequency; ?>}
        };
        var chart = new google.visualization.AreaChart(document.getElementById('area_chart'));
        chart.draw(data, options);
        
        var data = new google.visualization.DataTable();
        data.addColumn('string', 'Letter');
        data.addColumn('number', 'Frequency');
<?php
foreach ($countsFrequency as $letter => $lFrequency) {
    echo "data.addRow(['" . $letter . "', " . $lFrequency . "]);";
}
?>

        var options = {
            width: 800, height: 240,
            title: 'Secret message letter frequency after smoothing',
            vAxis: {title: 'Letter',  titleTextStyle: {color: 'red'}, maxValue: <?php echo $maxLFrequency; ?>}
        };
        var chart = new google.visualization.AreaChart(document.getElementById('area_chart_secret'));
        chart.draw(data, options);
        /********************************/
        
        var data = new google.visualization.DataTable();
        data.addColumn('string', 'Letter');
        data.addColumn('number', 'Message frequency');
        data.addColumn('number', 'Alphabet frequency')
<?php
foreach ($countsFrequency as $letter => $letterFrequency) {
    $originalLetter = $translationMap[$letter];
    $originalFrequency = $frequency[$originalLetter];
    echo "data.addRow(['" . $originalLetter . "', " . $letterFrequency . ", " . $originalFrequency . "]);";
}
?>

        var options = {
            width: 800, height: 240,
            title: 'Computed graph alignment after particle filter procedure',
            vAxis: {title: 'Letter',  titleTextStyle: {color: 'red'}, maxValue: <?php echo $maxLFrequency; ?>}
        };
        var chart = new google.visualization.AreaChart(document.getElementById('area_chart_align'));
        chart.draw(data, options);
        
    }
        </script>


    </head>
    <body>
        <h1>Particle filter demo</h1>

        <h2>Solving Caesarian cypher using particle filter graph alignment</h2>

        UPDATE<br/>
        
        - I fixed an error in laplace smoothing (was using only n, instead of k * n for divisor :-) )<br/>
        - I also changed weight calculation. I found out, that 1 / distance is kind of aggresive (non-linear) meaning that the more closer some point is, the greater is the magnitude of its weight gain. And this is not exactly what we want, since it is actually more probable, that the very close fit at some point might be a result of noise rather than useful information. So I changed it to 1 / sqrt(distance). It still rewards the close matches, but it is less aggressive and it actually give better results even with greater smoothing. I also played with some maxDistance - distance thing, but it turned out to be too complicated so I went for the sqrt option. But it is good to see, that the way of evaluating the measurement data is also imporant.<br/>
        - Visualization graph now shows not only non-normalized weights per particle but also sum of normalized weights (4th row) for all particles on that letter index, which shows how likely are these particles (particles corresponding to this letter index) to be sampled (recreated). (For example if there are 3 particles with 0.2 normalized weight, than the sum of that letter index would be 0.6, meaning that it is very likely that at least some of these particles will survive). You can see, that if some letter index has big non-normalized weight (meaning the frequency is very close), but there are very few particles (small size of the 5th row), the resulting normalized weight sum is very small, meaning that even though this index is good for this measurement, it is more likely to die. What it means is that it is good for THIS measurement, but this index overall didn't prove to be very consistent. You can compare the difference on the beggining, where there is same particle count for each letter index (and therefore the normalized weight correspond to the non-normalized) to the situation where some of the indexes are dominant (have greater number of particles, and therefore the indexes with small particle count get a smaller normalized weight even though they receive big non-normalized weight.).<br/>
        - Added graph at the bottom that show the final frequency graphs alignment after particle filter procedure. You can try how the 1 / distance weight can get more easily deceived by close point matches when using higher k and that 1 / sqrt(distance) is still not ideal for such higer k's.<br/>
        - Added option to smooth also the original frequency graph. The idea is, that when we smooth the the message frequency, smoothing also the original frequencies makes the graphs similar in terms of shape and since we don't have many data (that's why we used smoothing), this might be useful, because we look for the distance from original frequency.<br/>
        <hr/>
        UPDATE 5<br/>
        - Fixed some bugs - There was forgotten 3 multiplier for particle count so there was 3 times more of them than specified. Now it seems 1 particle for letter is not enough, more particles are better. Also there was an error from last update. When original alphabet smoothing was on, in the visualization remained weights of particles, that no longer existed (3th and 4th row had bubbles whereas 5th had none).
        <hr/>
        Thread on reddit: <a href="http://www.reddit.com/r/aiclass/comments/nlqsb/particle_filter_for_caesarian_cipher_nlp_exercise/">http://www.reddit.com/r/aiclass/comments/nlqsb/particle_filter_for_caesarian_cipher_nlp_exercise/</a><br/>
        Encoding tool: <a href="http://rumkin.com/tools/cipher/caesar.php">http://rumkin.com/tools/cipher/caesar.php</a>

        <form action="" method="post">
            Secret: <textarea cols="100" rows="5" name="secret"><?php echo htmlspecialchars($secret); ?></textarea><br/>
            Smoothing k (of message letter frequency): <input type="text" name="k" value="<?php echo $k; ?>" /><input type="checkbox" name="smoothOriginal" <?php if ($smoothOriginal) echo 'checked="checked"'; ?> /> Smooth also original alphabet<br/>
            Probability of particle shift fail (control noise ratio): <input type="text" name="noiseRatio" value="<?php echo $noiseRatio; ?>" /><br/>
            Particles per letter: <input type="text" name="particles" value="<?php echo $particlesPerLetter; ?>" /><br/>
            Non-normalized weight calculation: <input type="radio" name="useSqrt" value="1" <?php if ($useSqrt) echo 'checked="checked"'; ?>/> 1 / sqrt(distance) <input type="radio" name="useSqrt" value="0" <?php if (!$useSqrt) echo 'checked="checked"'; ?> /> 1 / distance<br/>
            <input type="submit" name="submit" value="Decode" />
        </form>

        <?php
        if ($decodedMessage) {
            echo '<p>Decoded: ' . htmlspecialchars($decodedMessage) . '</p>';
        }
        ?>
        Below is an animation of particle filtering process. At the top is original alphabet frequency (bigger size, bigger letter frequency). Second is the current measurement (frequency of letter in the encoded message). In the middle is computed non-normalized weight for single particle at specific index (1 / distance of measured frequency vs frequency of alphabet letter at that location). You should see, that the original letters which have similar frequency to the measurement result in bigger weight for corresponding particles. An at the bottom are current particles (bigger particles means more particles). You should see, that if the computed weight at specific point is big, the particles corresponding to that point will prosper (meaning that in the next step, the size will increase because there will be more of them). On the other hand, if there is lot of particles (big size) and their weight is small, in the next step they will start to die out (size will be smaller). The particles that are consistent should take over other particles after some time (big size and big weight = even bigger size).
        <div id="motion_div"></div>
        <div id="chart_div"></div>
        <div id="area_chart"></div>
        <div id="area_chart_secret"></div>
        <div id="area_chart_align"></div>

        <p>Visual made easy with help of Google Charts API<br/>
            Gallery: <a href="http://code.google.com/intl/cs-CZ/apis/chart/interactive/docs/gallery.html">http://code.google.com/intl/cs-CZ/apis/chart/interactive/docs/gallery.html</a><br/>
            Playground: <a href="http://code.google.com/apis/ajax/playground/#motion_chart">http://code.google.com/apis/ajax/playground/#motion_chart</a></p>
    </body>
</html>


<?php
$ipAddress = $_SERVER['REMOTE_ADDR'];
$isOwn = $ipAddress == '88.100.74.152';

if (!$isOwn) {
  $logEntry = date('d.m.Y H:i:s') . ' ' . $_SERVER['REMOTE_ADDR'] . ' ' . $_SERVER['HTTP_USER_AGENT'] . ' ' . $decodedMessage . PHP_EOL;
  $file = 'xyzlog.txt';
  $oldContent = file_get_contents($file);
  $newContent = $oldContent . $logEntry;
                                                          
  @file_put_contents($file, $newContent);
}
?>