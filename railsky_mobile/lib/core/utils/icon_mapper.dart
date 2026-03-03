import 'package:flutter/material.dart';

/// Maps Heroicon names to Flutter Material Icons
///
/// This mapper converts icon names from the backend (Heroicons format)
/// to corresponding Flutter Material Icons for display in the mobile app.
class IconMapper {
  /// Get Flutter IconData from Heroicon name
  ///
  /// Returns the corresponding Material Icon or a default icon if no mapping exists.
  static IconData getIcon(String? heroiconName) {
    if (heroiconName == null || heroiconName.isEmpty) {
      return Icons.event; // Default icon
    }

    // Map Heroicon names to Material Icons
    return _iconMap[heroiconName] ?? Icons.event;
  }

  /// Mapping from Heroicon names to Material Icons
  static final Map<String, IconData> _iconMap = {
    // Academic & Education
    'heroicon-o-academic-cap': Icons.school,
    'heroicon-o-book-open': Icons.menu_book,

    // Actions & Controls
    'heroicon-o-adjustments-horizontal': Icons.tune,
    'heroicon-o-adjustments-vertical': Icons.settings,
    'heroicon-o-arrow-path': Icons.refresh,
    'heroicon-o-arrow-uturn-left': Icons.undo,
    'heroicon-o-arrow-uturn-right': Icons.redo,

    // Arrows
    'heroicon-o-arrow-down': Icons.arrow_downward,
    'heroicon-o-arrow-up': Icons.arrow_upward,
    'heroicon-o-arrow-left': Icons.arrow_back,
    'heroicon-o-arrow-right': Icons.arrow_forward,
    'heroicon-o-arrow-trending-up': Icons.trending_up,
    'heroicon-o-arrow-trending-down': Icons.trending_down,

    // Archive & Storage
    'heroicon-o-archive-box': Icons.archive,
    'heroicon-o-folder': Icons.folder,
    'heroicon-o-folder-open': Icons.folder_open,

    // Badges & Status
    'heroicon-o-check-badge': Icons.verified,
    'heroicon-o-shield-check': Icons.verified_user,
    'heroicon-o-shield-exclamation': Icons.security,

    // Beaker & Science
    'heroicon-o-beaker': Icons.science,

    // Bells & Notifications
    'heroicon-o-bell': Icons.notifications,
    'heroicon-o-bell-alert': Icons.notifications_active,
    'heroicon-o-bell-slash': Icons.notifications_off,
    'heroicon-o-bell-snooze': Icons.notifications_paused,

    // Briefcase & Business
    'heroicon-o-briefcase': Icons.work,
    'heroicon-o-building-office': Icons.business,
    'heroicon-o-building-storefront': Icons.store,

    // Calendar & Time
    'heroicon-o-calendar': Icons.calendar_today,
    'heroicon-o-calendar-days': Icons.calendar_month,
    'heroicon-o-clock': Icons.access_time,

    // Camera & Media
    'heroicon-o-camera': Icons.camera_alt,
    'heroicon-o-photo': Icons.photo,
    'heroicon-o-film': Icons.movie,
    'heroicon-o-video-camera': Icons.videocam,

    // Charts & Analytics
    'heroicon-o-chart-bar': Icons.bar_chart,
    'heroicon-o-chart-pie': Icons.pie_chart,
    'heroicon-o-presentation-chart-bar': Icons.show_chart,
    'heroicon-o-presentation-chart-line': Icons.trending_up,

    // Chat & Communication
    'heroicon-o-chat-bubble-bottom-center': Icons.chat_bubble,
    'heroicon-o-chat-bubble-left': Icons.chat,
    'heroicon-o-envelope': Icons.email,
    'heroicon-o-envelope-open': Icons.mail_outline,
    'heroicon-o-phone': Icons.phone,

    // Checks & Success
    'heroicon-o-check': Icons.check,
    'heroicon-o-check-circle': Icons.check_circle,

    // Clipboard & Documents
    'heroicon-o-clipboard': Icons.assignment,
    'heroicon-o-clipboard-document': Icons.description,
    'heroicon-o-clipboard-document-check': Icons.assignment_turned_in,
    'heroicon-o-clipboard-document-list': Icons.list_alt,
    'heroicon-o-document': Icons.insert_drive_file,
    'heroicon-o-document-text': Icons.article,
    'heroicon-o-document-check': Icons.task_alt,
    'heroicon-o-document-plus': Icons.note_add,

    // Cloud
    'heroicon-o-cloud': Icons.cloud,
    'heroicon-o-cloud-arrow-down': Icons.cloud_download,
    'heroicon-o-cloud-arrow-up': Icons.cloud_upload,

    // Code & Development
    'heroicon-o-code-bracket': Icons.code,
    'heroicon-o-command-line': Icons.terminal,
    'heroicon-o-cpu-chip': Icons.memory,
    'heroicon-o-computer-desktop': Icons.computer,

    // Cog & Settings
    'heroicon-o-cog': Icons.settings,
    'heroicon-o-cog-6-tooth': Icons.settings,
    'heroicon-o-cog-8-tooth': Icons.settings,

    // Credit & Finance
    'heroicon-o-credit-card': Icons.credit_card,
    'heroicon-o-currency-dollar': Icons.attach_money,
    'heroicon-o-currency-euro': Icons.euro,
    'heroicon-o-banknotes': Icons.money,

    // Devices
    'heroicon-o-device-phone-mobile': Icons.phone_android,
    'heroicon-o-device-tablet': Icons.tablet,

    // Errors & Warnings
    'heroicon-o-exclamation-circle': Icons.error,
    'heroicon-o-exclamation-triangle': Icons.warning,
    'heroicon-o-x-circle': Icons.cancel,
    'heroicon-o-x-mark': Icons.close,

    // Eye & Visibility
    'heroicon-o-eye': Icons.visibility,
    'heroicon-o-eye-slash': Icons.visibility_off,

    // Faces & Emotions
    'heroicon-o-face-smile': Icons.sentiment_satisfied,
    'heroicon-o-face-frown': Icons.sentiment_dissatisfied,

    // Fire & Energy
    'heroicon-o-fire': Icons.local_fire_department,
    'heroicon-o-bolt': Icons.flash_on,
    'heroicon-o-light-bulb': Icons.lightbulb,

    // Flags & Markers
    'heroicon-o-flag': Icons.flag,
    'heroicon-o-map-pin': Icons.location_on,
    'heroicon-o-map': Icons.map,

    // Globe & World
    'heroicon-o-globe-alt': Icons.public,
    'heroicon-o-globe-americas': Icons.language,
    'heroicon-o-language': Icons.translate,

    // Hand Gestures
    'heroicon-o-hand-raised': Icons.back_hand,
    'heroicon-o-hand-thumb-up': Icons.thumb_up,
    'heroicon-o-hand-thumb-down': Icons.thumb_down,

    // Heart & Favorite
    'heroicon-o-heart': Icons.favorite,

    // Home
    'heroicon-o-home': Icons.home,
    'heroicon-o-home-modern': Icons.home,

    // Identification & Security
    'heroicon-o-identification': Icons.badge,
    'heroicon-o-key': Icons.vpn_key,
    'heroicon-o-lock-closed': Icons.lock,
    'heroicon-o-lock-open': Icons.lock_open,
    'heroicon-o-finger-print': Icons.fingerprint,

    // Inbox & Mail
    'heroicon-o-inbox': Icons.inbox,
    'heroicon-o-inbox-arrow-down': Icons.move_to_inbox,

    // Information
    'heroicon-o-information-circle': Icons.info,
    'heroicon-o-question-mark-circle': Icons.help,

    // Life & Medical
    'heroicon-o-lifebuoy': Icons.support,

    // Links
    'heroicon-o-link': Icons.link,

    // Lists & Menu
    'heroicon-o-list-bullet': Icons.list,
    'heroicon-o-queue-list': Icons.queue,
    'heroicon-o-bars-3': Icons.menu,

    // Magnifying Glass & Search
    'heroicon-o-magnifying-glass': Icons.search,
    'heroicon-o-magnifying-glass-plus': Icons.zoom_in,
    'heroicon-o-magnifying-glass-minus': Icons.zoom_out,

    // Megaphone & Announcements
    'heroicon-o-megaphone': Icons.campaign,

    // Microphone & Audio
    'heroicon-o-microphone': Icons.mic,
    'heroicon-o-musical-note': Icons.music_note,
    'heroicon-o-speaker-wave': Icons.volume_up,
    'heroicon-o-speaker-x-mark': Icons.volume_off,

    // Plus & Minus
    'heroicon-o-plus': Icons.add,
    'heroicon-o-plus-circle': Icons.add_circle,
    'heroicon-o-minus': Icons.remove,
    'heroicon-o-minus-circle': Icons.remove_circle,

    // Moon & Sun
    'heroicon-o-moon': Icons.nightlight,
    'heroicon-o-sun': Icons.wb_sunny,

    // Newspaper & Media
    'heroicon-o-newspaper': Icons.article,

    // Paint & Design
    'heroicon-o-paint-brush': Icons.brush,
    'heroicon-o-swatch': Icons.palette,

    // Paper & Documents
    'heroicon-o-paper-airplane': Icons.send,
    'heroicon-o-paper-clip': Icons.attach_file,

    // Pause & Play
    'heroicon-o-pause': Icons.pause,
    'heroicon-o-pause-circle': Icons.pause_circle,
    'heroicon-o-play': Icons.play_arrow,
    'heroicon-o-play-circle': Icons.play_circle,
    'heroicon-o-stop': Icons.stop,
    'heroicon-o-stop-circle': Icons.stop_circle,

    // Pencil & Edit
    'heroicon-o-pencil': Icons.edit,
    'heroicon-o-pencil-square': Icons.edit_note,

    // Power & Control
    'heroicon-o-power': Icons.power_settings_new,

    // Printer
    'heroicon-o-printer': Icons.print,

    // Puzzle
    'heroicon-o-puzzle-piece': Icons.extension,

    // QR Code
    'heroicon-o-qr-code': Icons.qr_code,

    // Rocket
    'heroicon-o-rocket-launch': Icons.rocket_launch,

    // Scale
    'heroicon-o-scale': Icons.balance,

    // Scissors
    'heroicon-o-scissors': Icons.content_cut,

    // Server
    'heroicon-o-server': Icons.dns,
    'heroicon-o-server-stack': Icons.storage,

    // Share
    'heroicon-o-share': Icons.share,

    // Shopping
    'heroicon-o-shopping-bag': Icons.shopping_bag,
    'heroicon-o-shopping-cart': Icons.shopping_cart,

    // Signal & Network
    'heroicon-o-signal': Icons.signal_cellular_alt,
    'heroicon-o-wifi': Icons.wifi,

    // Sparkles & Effects
    'heroicon-o-sparkles': Icons.auto_awesome,

    // Star & Rating
    'heroicon-o-star': Icons.star,

    // Tag
    'heroicon-o-tag': Icons.local_offer,

    // Ticket
    'heroicon-o-ticket': Icons.confirmation_number,

    // Trash & Delete
    'heroicon-o-trash': Icons.delete,

    // Trophy & Achievement
    'heroicon-o-trophy': Icons.emoji_events,

    // Truck & Delivery
    'heroicon-o-truck': Icons.local_shipping,

    // TV & Display
    'heroicon-o-tv': Icons.tv,

    // Users & People
    'heroicon-o-user': Icons.person,
    'heroicon-o-user-circle': Icons.account_circle,
    'heroicon-o-user-group': Icons.group,
    'heroicon-o-user-plus': Icons.person_add,
    'heroicon-o-user-minus': Icons.person_remove,
    'heroicon-o-users': Icons.people,

    // Wallet
    'heroicon-o-wallet': Icons.account_balance_wallet,

    // Wrench & Tools
    'heroicon-o-wrench': Icons.build,
    'heroicon-o-wrench-screwdriver': Icons.handyman,
  };
}
