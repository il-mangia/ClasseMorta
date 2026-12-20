package com.ilmangia.classemorta.data

import kotlin.math.roundToInt

internal data class RegisterItem(val key: String, val title: String, val message: String, val heading: String = "")

internal fun Grade.notification(): RegisterItem {
    val key = id.ifBlank { listOf(subject,date,type,period,value,description).joinToString("|") }
    val lines = notificationValue?.takeIf { it in 1.0..10.0 }
        ?.let { jokes[(it * 2).roundToInt()] }
    return RegisterItem("grade:$key", "Nuovo Voto In $subject",
        lines?.random() ?: value.ifBlank { "Apri Valutazioni" })
}

// Indice in mezzi punti, da 2 (voto 1) a 20 (voto 10).
internal val jokes = mapOf(
    20 to listOf(
        "ESCI DI CASA!!!1!!!1",
        "Ora anche i muri sanno che cosa studiavi",
        "Il prof ha chiuso il registro con reverenza come fosse un tomo sacro"),
    19 to listOf(
        "Ora anche i muri sanno che cosa studiavi (e chiedono l'autografo)",
        "Quasi perfetto: la lode l'ha tenuta in ostaggio per l'orgoglio personale",
        "Una virgola dal mito, ma in classe ti guardano già col \"lei\""),
    18 to listOf(
        "Il prof ha dovuto controllare due volte se avevi copiato... poi ha pianto",
        "Hai alzato l'asticella così tanto che il compagno dietro ha chiesto il paracadute",
        "Stile impeccabile, solo un piccolo brivido di umanità per non sembrare un'IA"),
    17 to listOf(
        "Quello \"0,5\" in meno è solo per farti restare con i piedi per terra",
        "Ottimo, ma il prof ha voluto ricordarti che la perfezione è un concetto filosofico",
        "Promosso a pieni voti morali, con una leggera tassa sull'entusiasmo"),
    16 to listOf(
        "Rispetto. Ti sei guadagnato il diritto di non aprire libro per 48 ore",
        "Solido come il cemento armato, zero drammi",
        "Il voto perfetto per dire \"sì, ho studiato, ma non esageriamo\""),
    15 to listOf(
        "Il voto della \"quasi gloria\": ci sei, ma il prof si è tenuto un margine",
        "Mezzo punto di suspense per tenerti sveglio fino alla prossima verifica",
        "Buono, anche se la penna rossa ha fatto un sospiro di rassegnazione"),
    14 to listOf(
        "Onesto. Non fa storia, ma almeno non fa vergognare i genitori al ricevimento",
        "Il voto \"svizzera\": neutrale, affidabile, zero polemiche",
        "Hai fatto il tuo, il registro non si è lamentato"),
    13 to listOf(
        "Salvato in corner con una scivolata degna del 93° minuto",
        "Quel mezzo punto è l'abbraccio di chi non aveva voglia di fare recupero",
        "A un passo dalla tranquillità, ma col fiatone"),
    12 to listOf(
        "Il miracolo in anticipo. Accendi un cero e non fare domande",
        "Sei politico: entri, esci, nessuno sa come hai fatto ma è valido",
        "L'arte del minimo sindacale eseguita con classe"),
    11 to listOf(
        "La terra di nessuno: il prof ha esitato col mouse sopra il registro per tre minuti",
        "Il limbo dei voti: non è bocciatura, è una diffida elegante",
        "\"Te lo do, ma non dirlo in giro\""),
    10 to listOf(
        "\"C'eri quasi, ma il cervello era in modalità aereo\"",
        "Il voto del \"potevi fare di più, ma oggi proprio no\"",
        "Una carezza fredda sulla nuca"),
    9 to listOf(
        "Hai scritto il tuo nome giusto, già è un 200 OK",
        "Un mezzo punto di pietà per l'inchiostro consumato",
        "Non è un disastro, è un cantiere aperto"),
    8 to listOf(
        "Silenzio tombale in classe. Anche il gesso si è rifiutato di toccare la lavagna",
        "L'arte astratta applicata alla verifica",
        "Il prof ha guardato il foglio cercando una chiave di lettura"),
    7 to listOf(
        "Il prof non si è nemmeno arrabbiato, ti ha guardato come un bug in produzione",
        "Una discesa così ripida che serviva il casco",
        "C'è un'idea di risposta, ma è rimasta in un altro universo"),
    6 to listOf(
        "Non è un voto, è un avviso di sfratto accademico",
        "Il foglio ha chiesto il divorzio dalla penna",
        "Hai trasformato l'interrogazione in un esperimento sociale"),
    5 to listOf(
        "Hai aperto il foglio solo per fare corrente",
        "Il mezzo punto è per esserti presentato con l'astuccio",
        "Un'allerta meteo su tutta la materia"),
    4 to listOf(
        "Segmentation fault durante l'interrogazione",
        "Due punti per l'audacia di aver risposto comunque",
        "Il prof ha preso un respiro profondo e ha cambiato argomento"),
    3 to listOf(
        "Un punto per la penna che funzionava, mezzo per l'impegno morale",
        "Quasi un reperto archeologico, ma ancora leggibile",
        "Hai ridefinito il concetto di \"non pervenuti\""),
    2 to listOf(
        "Il registro ha chiesto di essere riavviato per dimenticare",
        "Un monumento alla libertà di non sapere niente",
        "L'unico voto che fa sembrare il 2 un trionfo")
)
