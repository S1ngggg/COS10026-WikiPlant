<?php
/** Lists acknowledged resources and external references. */
require_once __DIR__ . '/includes/session.php'; ?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Acknowledgement - WikiPlant references and credits.">
    <meta name="author" content="Joshua Wong">
    <title>WikiPlant | Acknowledgement</title>
    <link rel="stylesheet" href="css/style.css">
    <meta name="keywords" content="WikiPlant, plants, biodiversity, acknowledgement">
</head>

<body class="blank-page acknowledgement-page">

    <?php include __DIR__ . '/includes/header.inc'; ?>

    <main class="blank-main acknowledgement-main" aria-label="Acknowledgement">
        <div class="wrap">
            <div class="page-header">
                <h1 class="page-title">Acknowledgement</h1>
                <p class="intro-text">
                    All the website links used for this assignment are credited below.
                </p>
            </div>

            <div class="ack-grid">

                <!-- 1. PHOTOS / PICTURES -->
                <section class="ack-section">
                    <h2>Photos / pictures</h2>

                    <h3 class="ack-page-heading">All Pages</h3>
                    <ul class="ack-list">
                        <li>
                            <p class="ack-source-description">WikiPlant Logo.</p>
                            <a class="ack-source-button ack-source-disabled"
                                href="#">
                                Custom designed by the WikiPlant team
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Forest tree vector reference.</p>
                            <a class="ack-source-button"
                               href="https://www.magnific.com/vectors/forest-trees"
                               target="_blank" rel="noopener noreferrer">
                                Magnific – Forest Trees
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                    </ul>

                    <h3 class="ack-page-heading">index.php</h3>
                    <ul class="ack-list">
                        <li>
                            <p class="ack-source-description">Background image for the Index page.</p>
                            <a class="ack-source-button"
                               href="https://unsplash.com/photos/green-trees-on-mountain-under-white-sky-during-daytime-GQRkxNuGq10"
                               target="_blank" rel="noopener noreferrer">
                                Unsplash – Forest Trees
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Picture of "The WikiPlant story".</p>
                            <a class="ack-source-button"
                               href="https://roseandferncounseling.com/become-a-client"
                               target="_blank" rel="noopener noreferrer">
                                Rose &amp; Fern
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Photo for Explore-family link.</p>
                            <a class="ack-source-button"
                               href="https://unsplash.com/photos/green-leaves-in-close-up-photography-TCh1_-nl0jI"
                               target="_blank" rel="noopener noreferrer">
                                Unsplash – Green Leaves
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Photo for Explore-Genera link.</p>
                            <a class="ack-source-button"
                               href="https://unsplash.com/photos/green-ferns-plant-_1UF_3TlKcQ"
                               target="_blank" rel="noopener noreferrer">
                                Unsplash – Green Ferns
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Photo for Explore-Species link.</p>
                            <a class="ack-source-button"
                               href="https://unsplash.com/photos/a-pink-flower-with-a-red-center-in-a-field-nsuW3KEHhm8"
                               target="_blank" rel="noopener noreferrer">
                                Unsplash – Pink Flower
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                    </ul>

                    <h3 class="ack-page-heading">Explorer Pages</h3>
                    <ul class="ack-list">
                        <li>
                            <p class="ack-source-description">
                                The forest background image used on the Explorer main page.
                            </p>
                            <a class="ack-source-button"
                               href="https://access-ci.org/using-supercomputers-to-better-understand-boreal-forest-changes/"
                               target="_blank" rel="noopener noreferrer">
                                ACCESS – Explorer Forest
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Monstera deliciosa photo.</p>
                            <a class="ack-source-button"
                               href="https://www.flickr.com/photos/47439717@N05/6629764665"
                               target="_blank" rel="noopener noreferrer">
                                Flickr – Photo
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Rosa canina photo.</p>
                            <a class="ack-source-button"
                               href="https://commons.wikimedia.org/wiki/File:Rosa_canina_focus_stacked-20220522-RM-123334.jpg"
                               target="_blank" rel="noopener noreferrer">
                                Wikimedia Commons
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Trifolium pratense photo.</p>
                            <a class="ack-source-button"
                               href="https://commons.wikimedia.org/wiki/File:Bombus_rupestris_-_Trifolium_pratense_-_Keila.jpg"
                               target="_blank" rel="noopener noreferrer">
                                Wikimedia Commons
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Fragaria vesca photo.</p>
                            <a class="ack-source-button"
                               href="https://sco.wikipedia.org/wiki/Fragaria_vesca"
                               target="_blank" rel="noopener noreferrer">
                                Scots Wikipedia
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Pisum sativum / Garden Pea photo.</p>
                            <a class="ack-source-button"
                               href="https://commons.wikimedia.org/wiki/File:Pisum_sativum_MHNT.BOT.2010.12.9.jpg"
                               target="_blank" rel="noopener noreferrer">
                                Wikimedia Commons
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">
                                Dracaena cinnabari / Socotra dragon tree photo.
                            </p>
                            <a class="ack-source-button"
                               href="https://ms.wikipedia.org/wiki/Fail:Socotra_dragon_tree.JPG"
                               target="_blank" rel="noopener noreferrer">
                                Malay Wikipedia
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li class="ack-button-group">
                            <p class="ack-source-description">Other Species &amp; Genera photos.</p>
                            <a class="ack-source-button"
                               href="https://commons.wikimedia.org/wiki/File:Rosa_banksiae_%285698920967%29.jpg"
                               target="_blank" rel="noopener noreferrer">
                                Wikimedia – Rosa banksiae
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://zh-yue.wikipedia.org/wiki/File:Trifolium_repens_inflorescence_-_Niitv%C3%A4lja.jpg"
                               target="_blank" rel="noopener noreferrer">
                                Cantonese Wiki – Trifolium repens
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                    </ul>

                    <!-- WikiPlant plant photo credits: start -->
                    <h3 class="ack-page-heading">
                        Additional Plant Photographs (Explorer and Identify)
                    </h3>
                    <ul class="ack-list">
                        <li class="ack-button-group">
                            <p class="ack-source-description">
                                <em>Chlorophytum comosum</em>
                                (chlorophytum-comosum.jpg).
                            </p>
                            <p class="ack-source-description">
                                Photographer: Juan Carlos Fonseca Mata.
                                License: CC BY-SA 4.0.
                                Local copy resized; filename changed.
                            </p>
                            <a class="ack-source-button"
                               href="https://commons.wikimedia.org/wiki/File:Malamadre_(Chlorophytum_comosum).jpg"
                               target="_blank" rel="noopener noreferrer">
                                Wikimedia Commons - Original Photo
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://creativecommons.org/licenses/by-sa/4.0/"
                               target="_blank" rel="noopener noreferrer">
                                CC BY-SA 4.0
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li class="ack-button-group">
                            <p class="ack-source-description">
                                <em>Fragaria moschata</em>
                                (fragaria-moschata.jpg).
                            </p>
                            <p class="ack-source-description">
                                Photographer: Dendrofil.
                                License: Public Domain.
                                Local copy resized; filename changed.
                            </p>
                            <a class="ack-source-button"
                               href="https://commons.wikimedia.org/wiki/File:Fragaria_moschata_detail.JPG"
                               target="_blank" rel="noopener noreferrer">
                                Wikimedia Commons - Original Photo
                                <span aria-hidden="true">&#8599;</span>
                            </a>

                        </li>
                        <li class="ack-button-group">
                            <p class="ack-source-description">
                                <em>Monstera acuminata</em>
                                (monstera-acuminata.jpg).
                            </p>
                            <p class="ack-source-description">
                                Photographer: Annika Lindqvist.
                                License: CC BY 4.0.
                                Local filename changed.
                            </p>
                            <a class="ack-source-button"
                               href="https://commons.wikimedia.org/wiki/File:Monstera_acuminata_in_Belize.jpg"
                               target="_blank" rel="noopener noreferrer">
                                Wikimedia Commons - Original Photo
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://creativecommons.org/licenses/by/4.0/"
                               target="_blank" rel="noopener noreferrer">
                                CC BY 4.0
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li class="ack-button-group">
                            <p class="ack-source-description">
                                <em>Pisum fulvum</em>
                                (pisum-fulvum.jpg).
                            </p>
                            <p class="ack-source-description">
                                Photographer: Eitan f.
                                License: CC BY-SA 3.0.
                                Local filename changed.
                            </p>
                            <a class="ack-source-button"
                               href="https://commons.wikimedia.org/wiki/File:Pisum_fulvum.JPG"
                               target="_blank" rel="noopener noreferrer">
                                Wikimedia Commons - Original Photo
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://creativecommons.org/licenses/by-sa/3.0/"
                               target="_blank" rel="noopener noreferrer">
                                CC BY-SA 3.0
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li class="ack-button-group">
                            <p class="ack-source-description">
                                <em>Spathiphyllum cannifolium</em>
                                (spathiphyllum-cannifolium.jpg).
                            </p>
                            <p class="ack-source-description">
                                Photographer: Krzysztof Ziarnek, Kenraiz.
                                License: CC BY-SA 4.0.
                                Local filename changed.
                            </p>
                            <a class="ack-source-button"
                               href="https://commons.wikimedia.org/wiki/File:Spathiphyllum_cannifolium_kz02.jpg"
                               target="_blank" rel="noopener noreferrer">
                                Wikimedia Commons - Original Photo
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://creativecommons.org/licenses/by-sa/4.0/"
                               target="_blank" rel="noopener noreferrer">
                                CC BY-SA 4.0
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li class="ack-button-group">
                            <p class="ack-source-description">
                                <em>Spathiphyllum wallisii</em>
                                (spathiphyllum-wallisii.jpg).
                            </p>
                            <p class="ack-source-description">
                                Photographer: Dharshini Vinayagam.
                                License: CC BY-SA 4.0.
                                Local copy resized; filename changed.
                            </p>
                            <a class="ack-source-button"
                               href="https://commons.wikimedia.org/wiki/File:Spathiphyllum_wallisii_flower.jpg"
                               target="_blank" rel="noopener noreferrer">
                                Wikimedia Commons - Original Photo
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://creativecommons.org/licenses/by-sa/4.0/"
                               target="_blank" rel="noopener noreferrer">
                                CC BY-SA 4.0
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                                            <li class="ack-button-group">
                            <p class="ack-source-description">
                                <em>Chlorophytum tuberosum</em> (chlorophytum-tuberosum.jpg).
                            </p>
                            <p class="ack-source-description">
                                Photographer: Dinesh Valke.
                                License: CC BY-SA 2.0.
                                Downloaded source image retained without further editing; local filename changed.
                            </p>
                            <a class="ack-source-button"
                               href="https://www.flickr.com/photos/dinesh_valke/581813872/"
                               target="_blank" rel="noopener noreferrer">
                                Flickr - Source Photograph
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://creativecommons.org/licenses/by-sa/2.0/"
                               target="_blank" rel="noopener noreferrer">
                                CC BY-SA 2.0
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li class="ack-button-group">
                            <p class="ack-source-description">
                                <em>Dracaena trifasciata</em> (dracaena-trifasciata.jpg).
                            </p>
                            <p class="ack-source-description">
                                Photographer: Greg III Espera.
                                License: CC BY 4.0.
                                Downloaded source image retained without further editing; local filename changed.
                            </p>
                            <a class="ack-source-button"
                               href="https://commons.wikimedia.org/wiki/File:Dracaena_trifasciata_28228715.jpg"
                               target="_blank" rel="noopener noreferrer">
                                Wikimedia Commons - Original Photo
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://creativecommons.org/licenses/by/4.0/"
                               target="_blank" rel="noopener noreferrer">
                                CC BY 4.0
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                                            <li class="ack-button-group">
                            <p class="ack-source-description">
                                <em>Rosa canina</em> (rosa-canina.jpg).
                            </p>
                            <p class="ack-source-description">
                                Photographer: Reinhold M&ouml;ller (Ermell).
                                License: CC BY-SA 4.0.
                                Local copy resized and renamed.
                            </p>
                            <a class="ack-source-button"
                               href="https://commons.wikimedia.org/wiki/File:Rosa_canina_focus_stacked-20220522-RM-123334.jpg"
                               target="_blank" rel="noopener noreferrer">
                                Wikimedia Commons - Source Photograph
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://creativecommons.org/licenses/by-sa/4.0/"
                               target="_blank" rel="noopener noreferrer">
                                CC BY-SA 4.0
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li class="ack-button-group">
                            <p class="ack-source-description">
                                <em>Fragaria vesca</em> (fragaria-vesca.jpg).
                            </p>
                            <p class="ack-source-description">
                                Photographer: Ivar Leidus.
                                License: CC BY-SA 4.0.
                                Local copy resized and renamed.
                            </p>
                            <a class="ack-source-button"
                               href="https://commons.wikimedia.org/wiki/File:Fragaria_vesca_fruit_-_Keila.jpg"
                               target="_blank" rel="noopener noreferrer">
                                Wikimedia Commons - Source Photograph
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://creativecommons.org/licenses/by-sa/4.0/"
                               target="_blank" rel="noopener noreferrer">
                                CC BY-SA 4.0
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li class="ack-button-group">
                            <p class="ack-source-description">
                                <em>Trifolium repens</em> (trifolium-repens.jpg).
                            </p>
                            <p class="ack-source-description">
                                Photographer: Ivar Leidus.
                                License: CC BY-SA 4.0.
                                Local copy resized and renamed.
                            </p>
                            <a class="ack-source-button"
                               href="https://commons.wikimedia.org/wiki/File:Trifolium_repens_inflorescence_-_Niitv%C3%A4lja.jpg"
                               target="_blank" rel="noopener noreferrer">
                                Wikimedia Commons - Source Photograph
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://creativecommons.org/licenses/by-sa/4.0/"
                               target="_blank" rel="noopener noreferrer">
                                CC BY-SA 4.0
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                    </ul>
                    <!-- WikiPlant plant photo credits: end -->

                    <h3 class="ack-page-heading">identify.php</h3>
                    <ul class="ack-list">
                        <li>
                            <p class="ack-source-description">Dog Rose unopened flower bud photo.</p>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Thousand-year_Rose#/media/File:20140426Rosa_canina14.jpg"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia – Dog Rose Bud
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Dog Rose fully opened flower photo.</p>
                            <a class="ack-source-button"
                               href="https://commons.wikimedia.org/wiki/File:Rosa_canina_focus_stacked-20220522-RM-123334.jpg"
                               target="_blank" rel="noopener noreferrer">
                                Wikimedia Commons – Dog Rose
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                    </ul>

                    <h3 class="ack-page-heading">About Us Pages</h3>
                    <ul class="ack-list">
                        <li>
                            <p class="ack-source-description">Terry's Night sky background reference.</p>
                            <a class="ack-source-button"
                               href="https://wallpapers.com/background/night-sky-background-a8b0ia6v7vmd3qs5.html"
                               target="_blank" rel="noopener noreferrer">
                                Wallpapers.com – Night Sky
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Bryan's background image reference.</p>
                            <a class="ack-source-button"
                               href="https://www.magnific.com/free-vector/evening-fog-tops-trees-pine-forest_6804326.htm#fromView=keyword&page=1&position=1&uuid=29745df3-16d8-40bd-af43-f852be7f4f93&track=ais_hybrid&query=Forest"
                               target="_blank" rel="noopener noreferrer">
                                Magnific – Pine Forest
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                    </ul>
                </section>

                <!-- 2. INFORMATION -->
                <section class="ack-section">
                    <h2>Information</h2>

                    <h3 class="ack-page-heading">All Pages</h3>
                    <ul class="ack-list">
                        <li>
                            <p class="ack-source-description">
                                Pinterest visual reference (Inspiration).
                            </p>
                            <a class="ack-source-button"
                               href="https://es.pinterest.com/pin/2462974793764048/"
                               target="_blank" rel="noopener noreferrer">
                                Pinterest
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                    </ul>

                    <h3 class="ack-page-heading">Explorer Pages</h3>
                    <ul class="ack-list">
                        <li>
                            <p class="ack-source-description">Monstera deliciosa info.</p>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Monstera_deliciosa"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia – Info
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Rosa canina info.</p>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Rosa_canina"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia – Info
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Trifolium pratense info.</p>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Trifolium_pratense"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia – Info
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Fragaria vesca info.</p>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Fragaria_vesca"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia – Info
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Pisum sativum info.</p>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Pea"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia – Info
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Dracaena cinnabari info.</p>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Dracaena_cinnabari"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia – Info
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li class="ack-button-group">
                            <p class="ack-source-description">Other Species &amp; Genera Info.</p>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Monstera_acuminata"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia – Monstera acuminata
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Musk_strawberry"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia – Musk strawberry
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Lathyrus_fulvus"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia – Lathyrus fulvus
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://www.inaturalist.org/taxa/138681-Pisum-fulvum"
                               target="_blank" rel="noopener noreferrer">
                                iNaturalist – Pisum fulvum
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Spathiphyllum"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia – Spathiphyllum
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Dracaena_trifasciata"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia – Dracaena trifasciata
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Chlorophytum_comosum"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia – Chlorophytum comosum
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li class="ack-button-group">
                            <p class="ack-source-description">Plant Families Information.</p>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Araceae"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia - Araceae
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Rosaceae"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia - Rosaceae
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Fabaceae"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia - Fabaceae
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Asparagaceae"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia - Asparagaceae
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li class="ack-button-group">
                            <p class="ack-source-description">Additional Plant Databases.</p>
                            <a class="ack-source-button"
                               href="https://bie.ala.org.au/species/https://id.biodiversity.org.au/taxon/apni/51737722"
                               target="_blank" rel="noopener noreferrer">
                                Atlas of Living Australia
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://www.wikidata.org/wiki/Q1164349"
                               target="_blank" rel="noopener noreferrer">
                                Wikidata
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                            <a class="ack-source-button"
                               href="https://www.cabidigitallibrary.org/doi/abs/10.1079/cabicompendium.36858"
                               target="_blank" rel="noopener noreferrer">
                                CABI Digital Library
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                    </ul>

                    <h3 class="ack-page-heading">identify.php</h3>
                    <ul class="ack-list">
                        <li>
                            <p class="ack-source-description">
                                General plant information: Dog Rose.
                            </p>
                            <a class="ack-source-button"
                               href="https://en.wikipedia.org/wiki/Rosa_canina"
                               target="_blank" rel="noopener noreferrer">
                                Wikipedia – Dog Rose
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">
                                Research article on modern possibilities for plant
                                identification keys in biology education.
                            </p>
                            <a class="ack-source-button"
                               href="https://www.researchgate.net/publication/365685460_Plant_Identification_in_the_21st_Century-What_Possibilities_Do_Modern_Identification_Keys_Offer_for_Biology_Lessons"
                               target="_blank" rel="noopener noreferrer">
                                ResearchGate – Plant ID
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">
                                Plant identification reference document.
                            </p>
                            <a class="ack-source-button"
                               href="https://www.nrcs.usda.gov/sites/default/files/2022-10/Plant%20Identification.pdf"
                               target="_blank" rel="noopener noreferrer">
                                USDA NRCS – PDF
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                    </ul>

                    <h3 class="ack-page-heading">Technical References</h3>
                    <ul class="ack-list">
                        <li>
                            <p class="ack-source-description">PHP mysqli prepared statements and database connectivity.</p>
                            <a class="ack-source-button" href="https://www.php.net/manual/en/mysqli.quickstart.php" target="_blank" rel="noopener noreferrer">PHP Manual – MySQLi <span aria-hidden="true">&#8599;</span></a>
                        </li>
                        <li>
                            <p class="ack-source-description">PHP password hashing and password verification.</p>
                            <a class="ack-source-button" href="https://www.php.net/passwords" target="_blank" rel="noopener noreferrer">PHP Manual – Password Hashing <span aria-hidden="true">&#8599;</span></a>
                        </li>
                        <li>
                            <p class="ack-source-description">Selenium IDE record-and-playback testing tool.</p>
                            <a class="ack-source-button" href="https://www.selenium.dev/documentation/ide/" target="_blank" rel="noopener noreferrer">Selenium – IDE Documentation <span aria-hidden="true">&#8599;</span></a>
                        </li>
                        <li>
                            <p class="ack-source-description">Apache per-directory access rules used for protected internal files.</p>
                            <a class="ack-source-button" href="https://httpd.apache.org/docs/current/en/howto/htaccess.html" target="_blank" rel="noopener noreferrer">Apache HTTP Server – .htaccess <span aria-hidden="true">&#8599;</span></a>
                        </li>
                        <li>
                            <p class="ack-source-description">Google Maps - Embedded plant distribution maps.</p>
                            <a class="ack-source-button"
                               href="https://developers.google.com/maps"
                               target="_blank" rel="noopener noreferrer">
                                View reference
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">MDN - Responsive Design.</p>
                            <a class="ack-source-button"
                               href="https://developer.mozilla.org/en-US/docs/Learn_web_development/Core/CSS_layout/Responsive_Design"
                               target="_blank" rel="noopener noreferrer">
                                View reference
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">MDN - CSS Position.</p>
                            <a class="ack-source-button"
                               href="https://developer.mozilla.org/en-US/docs/Web/CSS/position"
                               target="_blank" rel="noopener noreferrer">
                                View reference
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">MDN - CSS Transform.</p>
                            <a class="ack-source-button"
                               href="https://developer.mozilla.org/en-US/docs/Web/CSS/transform"
                               target="_blank" rel="noopener noreferrer">
                                View reference
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">W3Schools - Responsive Web Design.</p>
                            <a class="ack-source-button"
                               href="https://www.w3schools.com/css/css_rwd_intro.asp"
                               target="_blank" rel="noopener noreferrer">
                                View reference
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                    </ul>
                </section>

                <!-- 3. ICONS -->
                <section class="ack-section">
                    <h2>Icons</h2>

                    <h3 class="ack-page-heading">All Pages</h3>
                    <ul class="ack-list">
                        <li>
                            <p class="ack-source-description">Right arrow symbol (&rarr;).</p>
                            <a class="ack-source-button"
                               href="https://www.compart.com/en/unicode/U+2192"
                               target="_blank" rel="noopener noreferrer">
                                Compart – Right Arrow
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Up-right arrow symbol (&nearr;).</p>
                            <a class="ack-source-button"
                               href="https://www.compart.com/en/unicode/U+2197"
                               target="_blank" rel="noopener noreferrer">
                                Compart – Up-Right Arrow
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Back-to-top arrow icon.</p>
                            <a class="ack-source-button"
                               href="https://www.flaticon.com/free-icon/top_3838680?term=upward+arrow&amp;page=1&amp;position=9&amp;origin=search&amp;related_id=3838680"
                               target="_blank" rel="noopener noreferrer">
                                Flaticon – Upward Arrow
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Location pin symbol.</p>
                            <a class="ack-source-button"
                               href="https://www.flaticon.com/free-icon/pin_18911242?term=location&amp;page=1&amp;position=45&amp;origin=tag&amp;related_id=18911242"
                               target="_blank" rel="noopener noreferrer">
                                Flaticon – Location Pin
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Down arrow symbol.</p>
                            <a class="ack-source-button"
                               href="https://www.flaticon.com/free-icon/down-arrow_2989995?term=down+arrow&amp;page=1&amp;position=8&amp;origin=tag&amp;related_id=2989995"
                               target="_blank" rel="noopener noreferrer">
                                Flaticon – Down Arrow
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Checkmark symbol (&#10003;).</p>
                            <a class="ack-source-button"
                               href="https://wumbo.net/symbols/checkmark/"
                               target="_blank" rel="noopener noreferrer">
                                Wumbo – Checkmark
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">
                                Clockwise open circle arrow symbol (&#8634;).
                            </p>
                            <a class="ack-source-button"
                               href="https://www.compart.com/en/unicode/U+21BB"
                               target="_blank" rel="noopener noreferrer">
                                Compart – Clockwise Arrow
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Red star graphic reference.</p>
                            <a class="ack-source-button"
                               href="https://www.magnific.com/free-photos-vectors/red-star-png"
                               target="_blank" rel="noopener noreferrer">
                                Magnific – Red Star
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">Copyright symbol (&copy;) reference.</p>
                            <a class="ack-source-button"
                               href="https://www.britannica.com/topic/copyright-symbol"
                               target="_blank" rel="noopener noreferrer">
                                Britannica – Copyright
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                    </ul>

                    <h3 class="ack-page-heading">identify.php</h3>
                    <ul class="ack-list">
                        <li>
                            <p class="ack-source-description">
                                Upload icon used for the Identify page.
                            </p>
                            <a class="ack-source-button"
                               href="https://www.flaticon.com/free-icon/upload_9479936?term=upload&amp;page=2&amp;position=15&amp;origin=tag&amp;related_id=9479936"
                               target="_blank" rel="noopener noreferrer">
                                Flaticon – Upload Icon
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                    </ul>
                </section>

                <!-- 4. BUTTONS -->
                <section class="ack-section">
                    <h2>Buttons</h2>

                    <h3 class="ack-page-heading">All Pages</h3>
                    <ul class="ack-list">
                        <li>
                            <p class="ack-source-description">
                                Google Fonts – Fraunces and Work Sans font families.
                            </p>
                            <a class="ack-source-button"
                               href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,340;0,9..144,480;0,9..144,600;1,0..144,400;1,9..144,500&amp;family=Work+Sans:wght@400;500;600&amp;display=swap"
                               target="_blank" rel="noopener noreferrer">
                                Google Fonts – Fraunces &amp; Work Sans
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">
                                Google Fonts – Inter font family.
                            </p>
                            <a class="ack-source-button"
                               href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap"
                               target="_blank" rel="noopener noreferrer">
                                Google Fonts – Inter
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                        <li>
                            <p class="ack-source-description">
                                CSS hover effect reference for buttons.
                            </p>
                            <a class="ack-source-button"
                               href="https://developer.mozilla.org/en-US/docs/Web/CSS/:hover"
                               target="_blank" rel="noopener noreferrer">
                                MDN – CSS Hover
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/includes/footer.inc'; ?>

</body>
</html>

