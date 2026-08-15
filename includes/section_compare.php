<section id="comparatif">
  <div class="container">
    <div class="section-head reveal">
      <span class="label-tag">Comparatif</span>
      <h2>IM-SYSTEM vs alternatives</h2>
    </div>
    <div class="compare-wrap reveal">
      <table class="compare">
        <thead>
          <tr><th>Critere</th><th class="col-ims">IM-SYSTEM</th><th>Excel / manuel</th><th>ERP importe</th></tr>
        </thead>
        <tbody>
          <?php foreach ($site['compare'] as $row): ?>
          <tr>
            <td><?= siteEscape($row['feature']) ?></td>
            <td class="col-ims"><?= $row['ims'] === true ? '<span class="yes">&#10003;</span>' : '<span class="partial">Partiel</span>' ?></td>
            <td><?= $row['excel'] === true ? '<span class="yes">&#10003;</span>' : ($row['excel'] === 'partial' ? '<span class="partial">Partiel</span>' : '<span class="no">&#8212;</span>') ?></td>
            <td><?= $row['import'] === true ? '<span class="yes">&#10003;</span>' : ($row['import'] === 'partial' ? '<span class="partial">Partiel</span>' : '<span class="no">&#8212;</span>') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
