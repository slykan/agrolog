$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Drawing
$projectRoot = Split-Path $PSScriptRoot -Parent
$outputDir = Join-Path $PSScriptRoot 'play-store-tablet-10inch'
New-Item -ItemType Directory -Path $outputDir -Force | Out-Null

function Rounded-Path([single]$x, [single]$y, [single]$w, [single]$h, [single]$radius) {
    $path = [System.Drawing.Drawing2D.GraphicsPath]::new()
    $d = $radius * 2
    $path.AddArc($x, $y, $d, $d, 180, 90)
    $path.AddArc($x + $w - $d, $y, $d, $d, 270, 90)
    $path.AddArc($x + $w - $d, $y + $h - $d, $d, $d, 0, 90)
    $path.AddArc($x, $y + $h - $d, $d, $d, 90, 90)
    $path.CloseFigure()
    return $path
}

$items = @(
    @{ File='01-karta-parcela.png'; Source='tablet1.jpg'; Title='Vaše parcele.'; Accent='Uvijek pregledno.'; Subtitle="Karta parcela i vremenska prognoza`nza planiranje radova na gospodarstvu."; Detail='Parcele i prognoza'; CropMap=$true },
    @{ File='02-pregled-gospodarstva.png'; Source='tablet2.jpg'; Title='Gospodarstvo'; Accent='na jednom mjestu.'; Subtitle="Površine, aktivnosti i pregled po mjesecima.`nVažni podaci dostupni na tabletu."; Detail='Pregled gospodarstva' },
    @{ File='03-evidencija-gnojidbe.png'; Source='tablet3.jpg'; Title='Evidencija gnojidbe.'; Accent='Uredna i dostupna.'; Subtitle="Zapisi po parcelama i kulturama,`nuz pregled podataka i izvoz u PDF."; Detail='Evidencija gnojidbe' },
    @{ File='04-mehanizacija.png'; Source='tablet5.jpg'; Title='Mehanizacija'; Accent='pod kontrolom.'; Subtitle="Registracije, osiguranja i servisni rokovi.`nPregled strojeva i vozila na jednom mjestu."; Detail='Strojevi i rokovi' }
)
$logo = [System.Drawing.Image]::FromFile((Join-Path $projectRoot 'public/images/logo/agro-log-bijeli.png'))
$white = [System.Drawing.SolidBrush]::new([System.Drawing.ColorTranslator]::FromHtml('#F8FAF4'))
$lime = [System.Drawing.SolidBrush]::new([System.Drawing.ColorTranslator]::FromHtml('#A4D326'))
$muted = [System.Drawing.SolidBrush]::new([System.Drawing.ColorTranslator]::FromHtml('#C5D8CA'))
$dark = [System.Drawing.SolidBrush]::new([System.Drawing.ColorTranslator]::FromHtml('#111A18'))
$screenBrush = [System.Drawing.SolidBrush]::new([System.Drawing.Color]::White)
$border = [System.Drawing.Pen]::new([System.Drawing.Color]::FromArgb(95, 205, 222, 208), 2)
$titleFont = [System.Drawing.Font]::new('Segoe UI', 78, [System.Drawing.FontStyle]::Bold, [System.Drawing.GraphicsUnit]::Pixel)
$bodyFont = [System.Drawing.Font]::new('Segoe UI', 30, [System.Drawing.FontStyle]::Regular, [System.Drawing.GraphicsUnit]::Pixel)
$smallFont = [System.Drawing.Font]::new('Segoe UI', 23, [System.Drawing.FontStyle]::Regular, [System.Drawing.GraphicsUnit]::Pixel)
$labelFont = [System.Drawing.Font]::new('Segoe UI', 20, [System.Drawing.FontStyle]::Bold, [System.Drawing.GraphicsUnit]::Pixel)
try {
    foreach ($item in $items) {
        $destination = Join-Path $outputDir $item.File
        if (Test-Path -LiteralPath $destination) { throw "Output already exists: $destination" }
        $canvas = [System.Drawing.Bitmap]::new(1920,1080,[System.Drawing.Imaging.PixelFormat]::Format24bppRgb)
        $g = [System.Drawing.Graphics]::FromImage($canvas)
        $source = [System.Drawing.Image]::FromFile((Join-Path $projectRoot ('images screens/' + $item.Source)))
        try {
            $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
            $g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
            $g.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality
            $g.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::AntiAliasGridFit
            $gradient = [System.Drawing.Drawing2D.LinearGradientBrush]::new([System.Drawing.Point]::new(0,0),[System.Drawing.Point]::new(1920,1080),[System.Drawing.ColorTranslator]::FromHtml('#02291F'),[System.Drawing.ColorTranslator]::FromHtml('#145A3D'))
            $g.FillRectangle($gradient,0,0,1920,1080)
            $gradient.Dispose()
            $linePen = [System.Drawing.Pen]::new([System.Drawing.Color]::FromArgb(28,164,211,38), 2)
            for ($i=0; $i -lt 7; $i++) {
                $offset = $i * 67
                $g.DrawBezier($linePen, [single](-200),[single](720+$offset),[single]430,[single](1080+$offset),[single]960,[single](780+$offset),[single]2100,[single](620+$offset))
            }
            $linePen.Dispose()
            $logoHeight = [single](470.0 * $logo.Height / $logo.Width)
            $g.DrawImage($logo,[System.Drawing.RectangleF]::new(108,92,470,$logoHeight))
            $g.DrawString('AGROLOG ZA TABLET',$labelFont,$muted,110,255)
            $g.DrawString($item.Title,$titleFont,$white,102,323)
            $g.DrawString($item.Accent,$titleFont,$lime,102,422)
            $g.FillRectangle($lime,110,545,110,5)
            $g.DrawString($item.Subtitle,$bodyFont,$muted,[System.Drawing.RectangleF]::new(108,595,930,150))
            $g.FillEllipse($lime,112,889,12,12)
            $g.DrawString($item.Detail,$smallFont,$white,142,877)
            $g.DrawString('agro-log.app',$smallFont,$muted,110,971)

            # Genuine portrait tablet screenshot; no generated or retyped application UI.
            $shadow = [System.Drawing.SolidBrush]::new([System.Drawing.Color]::FromArgb(50,0,0,0))
            $shadowPath = Rounded-Path 1166 103 652 895 40
            $g.FillPath($shadow,$shadowPath)
            $shadowPath.Dispose(); $shadow.Dispose()
            $framePath = Rounded-Path 1152 87 652 895 40
            $g.FillPath($dark,$framePath)
            $g.DrawPath($border,$framePath)
            $framePath.Dispose()
            $screenPath = Rounded-Path 1173 121 610 824 14
            $g.FillPath($screenBrush,$screenPath)
            $state = $g.Save()
            $g.SetClip($screenPath)
            $sx=0.0; $sy=0.0; $sw=[double]$source.Width; $sh=[double]$source.Height
            if ($item.CropMap) {
                # Remove the welcome name and the advertising strip from the provided screenshot.
                $sy=80.0; $sh=480.0
            }
            $scale = [Math]::Min(610.0/$sw,824.0/$sh)
            $dw=[single]($sw*$scale); $dh=[single]($sh*$scale)
            $dx=[single](1173+(610-$dw)/2); $dy=[single](121+(824-$dh)/2)
            $g.DrawImage($source,[System.Drawing.RectangleF]::new($dx,$dy,$dw,$dh),[System.Drawing.RectangleF]::new([single]$sx,[single]$sy,[single]$sw,[single]$sh),[System.Drawing.GraphicsUnit]::Pixel)
            $g.Restore($state)
            $screenPath.Dispose()
            $g.FillEllipse($muted,1473,101,8,8)
            $canvas.Save($destination,[System.Drawing.Imaging.ImageFormat]::Png)
        } finally { $source.Dispose(); $g.Dispose(); $canvas.Dispose() }
        $check = [System.Drawing.Image]::FromFile($destination)
        try {
            $bytes = (Get-Item -LiteralPath $destination).Length
            if ($check.Width -ne 1920 -or $check.Height -ne 1080 -or $bytes -gt 8MB) { throw 'Screenshot validation failed' }
            [PSCustomObject]@{File=$item.File;Width=$check.Width;Height=$check.Height;Bytes=$bytes;PixelFormat=$check.PixelFormat}
        } finally { $check.Dispose() }
    }
} finally {
    $logo.Dispose(); $white.Dispose(); $lime.Dispose(); $muted.Dispose(); $dark.Dispose(); $screenBrush.Dispose(); $border.Dispose()
    $titleFont.Dispose(); $bodyFont.Dispose(); $smallFont.Dispose(); $labelFont.Dispose()
}
Compress-Archive -Path (Join-Path $outputDir '*.png') -DestinationPath (Join-Path $outputDir 'agrolog-tablet-10inch-4-slike.zip')
