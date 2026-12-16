import 'dart:ui';

import 'package:google_fonts/google_fonts.dart';
import 'package:material_ui/material_ui.dart';

/// Palet warna utama yang digunakan di seluruh modul dashboard.
class DashboardColors {
  DashboardColors._();

  static const Color mistBlue = Color(0xFF287FA5);
  static const Color iceBlue = Color(0xFF42C2DC);
  static const Color darkBlue = Color(0xFF174C69);
  static const Color secondaryText = Color(0xFF668BA0);
}

TextStyle dashboardTextStyle({
  Color color = DashboardColors.darkBlue,
  double size = 12,
  FontWeight weight = FontWeight.w600,
}) {
  return GoogleFonts.manrope(
    color: color,
    fontSize: size,
    fontWeight: weight,
  );
}

/// Kontainer glassmorphism standar untuk kartu dan panel dashboard.
class GlassSurface extends StatelessWidget {
  const GlassSurface({
    super.key,
    required this.child,
    this.padding = 14,
    this.radius = 20,
    this.opacity = 0.48,
  });

  final Widget child;
  final double padding;
  final double radius;
  final double opacity;

  @override
  Widget build(BuildContext context) {
    return ClipRRect(
      borderRadius: BorderRadius.circular(radius),
      child: BackdropFilter(
        filter: ImageFilter.blur(sigmaX: 16, sigmaY: 16),
        child: Container(
          width: double.infinity,
          padding: EdgeInsets.all(padding),
          decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: opacity),
            borderRadius: BorderRadius.circular(radius),
            border: Border.all(
              color: Colors.white.withValues(alpha: 0.88),
              width: 1.2,
            ),
            boxShadow: [
              BoxShadow(
                color: DashboardColors.mistBlue.withValues(alpha: 0.045),
                blurRadius: 16,
                offset: const Offset(0, 5),
              ),
            ],
          ),
          // ListTile dan SwitchListTile perlu Material langsung di atasnya
          // agar warna latar dan efek ink splash tidak tertutup Container.
          child: Material(type: MaterialType.transparency, child: child),
        ),
      ),
    );
  }
}

class GlassIconButton extends StatelessWidget {
  const GlassIconButton({
    super.key,
    required this.child,
    this.radius = 16,
  });

  final Widget child;
  final double radius;

  @override
  Widget build(BuildContext context) {
    return ClipRRect(
      borderRadius: BorderRadius.circular(radius),
      child: BackdropFilter(
        filter: ImageFilter.blur(sigmaX: 14, sigmaY: 14),
        child: Container(
          decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: 0.42),
            borderRadius: BorderRadius.circular(radius),
            border: Border.all(color: Colors.white.withValues(alpha: 0.85)),
          ),
          child: child,
        ),
      ),
    );
  }
}

class DashboardIconBox extends StatelessWidget {
  const DashboardIconBox({super.key, required this.icon});

  final IconData icon;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 43,
      height: 43,
      decoration: BoxDecoration(
        color: const Color(0xFFE5F4FB).withValues(alpha: 0.72),
        borderRadius: BorderRadius.circular(14),
      ),
      child: Icon(icon, color: DashboardColors.mistBlue),
    );
  }
}

class DashboardEyebrow extends StatelessWidget {
  const DashboardEyebrow(this.text, {super.key});

  final String text;

  @override
  Widget build(BuildContext context) {
    return Text(
      text,
      style: dashboardTextStyle(
        color: DashboardColors.secondaryText,
        size: 9,
        weight: FontWeight.w800,
      ),
    );
  }
}

class DashboardSoftTag extends StatelessWidget {
  const DashboardSoftTag(this.text, {super.key});

  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
      decoration: BoxDecoration(
        color: const Color(0xFFE4F3FB).withValues(alpha: 0.82),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Text(
        text,
        style: dashboardTextStyle(
          color: DashboardColors.mistBlue,
          size: 9,
          weight: FontWeight.w800,
        ),
      ),
    );
  }
}

class DashboardBadge extends StatelessWidget {
  const DashboardBadge({
    super.key,
    required this.text,
    required this.background,
    required this.foreground,
    this.icon,
  });

  final String text;
  final Color background;
  final Color foreground;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(20),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (icon != null) ...[
            Icon(icon, color: foreground, size: 11),
            const SizedBox(width: 4),
          ],
          Text(
            text,
            style: dashboardTextStyle(
              color: foreground,
              size: 9,
              weight: FontWeight.w800,
            ),
          ),
        ],
      ),
    );
  }
}

class DashboardSmallStatusPill extends StatelessWidget {
  const DashboardSmallStatusPill(
    this.text, {
    super.key,
    this.active = true,
  });

  final String text;
  final bool active;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: active ? const Color(0xFFE0F6F5) : const Color(0xFFFFF1DB),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(
            active ? Icons.check_circle_rounded : Icons.info_rounded,
            color: active ? const Color(0xFF28A99F) : const Color(0xFFC58A2B),
            size: 12,
          ),
          const SizedBox(width: 5),
          Text(
            text,
            style: dashboardTextStyle(
              color: active ? const Color(0xFF218A83) : const Color(0xFF9A6B25),
              size: 9,
              weight: FontWeight.w800,
            ),
          ),
        ],
      ),
    );
  }
}

class DashboardSoftInfoStrip extends StatelessWidget {
  const DashboardSoftInfoStrip({
    super.key,
    required this.leading,
    required this.title,
    required this.trailing,
  });

  final Widget leading;
  final String title;
  final String trailing;

  @override
  Widget build(BuildContext context) {
    return GlassSurface(
      padding: 10,
      radius: 18,
      opacity: 0.34,
      child: Row(
        children: [
          leading,
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              title,
              style: dashboardTextStyle(
                color: DashboardColors.mistBlue,
                size: 10,
                weight: FontWeight.w800,
              ),
            ),
          ),
          Flexible(
            child: Text(
              trailing,
              textAlign: TextAlign.end,
              style: dashboardTextStyle(
                color: DashboardColors.mistBlue,
                size: 9,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class DashboardSectionTitle extends StatelessWidget {
  const DashboardSectionTitle(this.title, {super.key, this.action});

  final String title;
  final String? action;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: Text(
            title,
            style: GoogleFonts.epilogue(
              color: DashboardColors.darkBlue,
              fontSize: 16,
              fontWeight: FontWeight.w800,
            ),
          ),
        ),
        if (action != null)
          Text(
            action!,
            style: dashboardTextStyle(
              color: DashboardColors.mistBlue,
              size: 10,
              weight: FontWeight.w800,
            ),
          ),
      ],
    );
  }
}

class DashboardInfoRow extends StatelessWidget {
  const DashboardInfoRow({
    super.key,
    required this.label,
    required this.value,
    required this.icon,
  });

  final String label;
  final String value;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 9),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 14, color: DashboardColors.mistBlue),
          const SizedBox(width: 8),
          SizedBox(
            width: 105,
            child: Text(
              label,
              style: dashboardTextStyle(
                color: DashboardColors.secondaryText,
                size: 9,
              ),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: dashboardTextStyle(
                color: DashboardColors.darkBlue,
                size: 9,
                weight: FontWeight.w800,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class DashboardInlineInfo extends StatelessWidget {
  const DashboardInlineInfo({
    super.key,
    required this.icon,
    required this.text,
  });

  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, color: DashboardColors.mistBlue, size: 14),
        const SizedBox(width: 4),
        Text(
          text,
          style: dashboardTextStyle(
            color: DashboardColors.mistBlue,
            size: 9,
            weight: FontWeight.w700,
          ),
        ),
      ],
    );
  }
}

class DashboardActionButton extends StatelessWidget {
  const DashboardActionButton({
    super.key,
    required this.icon,
    required this.label,
    required this.background,
    required this.foreground,
    required this.onTap,
  });

  final IconData icon;
  final String label;
  final Color background;
  final Color foreground;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: background.withValues(alpha: 0.82),
      borderRadius: BorderRadius.circular(25),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(25),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 12),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(icon, color: foreground, size: 15),
              const SizedBox(width: 5),
              Flexible(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: dashboardTextStyle(
                    color: foreground,
                    size: 9,
                    weight: FontWeight.w800,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class DashboardScrollPage extends StatelessWidget {
  const DashboardScrollPage({super.key, required this.children});

  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      bottom: false,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(
          parent: BouncingScrollPhysics(),
        ),
        padding: const EdgeInsets.fromLTRB(20, 17, 20, 125),
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 650),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: children,
            ),
          ),
        ),
      ),
    );
  }
}

class DashboardPageIntro extends StatelessWidget {
  const DashboardPageIntro({
    super.key,
    required this.title,
    required this.subtitle,
    this.icon,
  });

  final String title;
  final String subtitle;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 16),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: GoogleFonts.epilogue(
                    color: DashboardColors.darkBlue,
                    fontSize: 20,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 5),
                Text(
                  subtitle,
                  style: dashboardTextStyle(
                    color: DashboardColors.secondaryText,
                    size: 10,
                  ),
                ),
              ],
            ),
          ),
          if (icon != null) DashboardIconBox(icon: icon!),
        ],
      ),
    );
  }
}
