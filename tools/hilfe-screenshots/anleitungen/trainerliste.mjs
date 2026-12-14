/** Recording for app/data/hilfe/15-trainerliste.php. */

export default async function ablauf({ seite, markiere, foto }) {
    const leiste = seite.getByRole('navigation', { name: 'Hauptnavigation' });
    await seite.goto('/app/mitglieder');
    await leiste.getByRole('link', { name: 'Listen', exact: true }).click();

    const reiter = seite.getByRole('navigation', { name: 'Listen' }).getByRole('link', { name: 'Eigene Auswahl', exact: true });
    await markiere(reiter);
    await foto(2);

    await reiter.click();
    await seite.getByRole('heading', { name: 'Eigene Auswahl', level: 2 }).waitFor();
    await seite.getByLabel('Vorlage').selectOption({ label: 'E-Jugend' });
    await seite.getByRole('button', { name: 'Anzeigen', exact: true }).click();
    await seite.getByText(/E-Jugend, Saison \d{4}\/\d{2}/).first().waitFor();
    // Leon Wagner (1033) is one of the active E-Jugend children of the sample data.
    await seite.getByRole('row', { name: /Wagner/ }).waitFor();
    await markiere(seite.getByLabel('Vorlage'));
    await foto(3);

    await seite.getByRole('combobox', { name: 'Status' }).waitFor();

    const spalten = seite.locator('details.filter-mehrfach');
    await spalten.locator('summary').click();
    await markiere(spalten.getByLabel('noch dabei?'));
    await foto(5);
    await spalten.locator('summary').click();

    await seite.getByRole('heading', { name: 'Liste exportieren' }).waitFor();
    await seite.getByRole('button', { name: 'Liste exportieren', exact: true }).waitFor();
    const format = seite.getByRole('combobox', { name: 'Dateiformat' });
    await format.selectOption({ label: 'PDF-Datei (pdf)' });
    await markiere(format);
    await foto(6);
}
